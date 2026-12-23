<?php
/**
 * PersuratanModel - Model Terpadu Modul Persuratan Yayasan & Persuratan Sekolah
 * Portal BIP - SIT Bina Insan Palu
 */

class PersuratanModel
{
    private static bool $schemaInitialized = false;

    private static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Pastikan tabel persuratan & registrasi modul/RBAC tersedia
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaInitialized) {
            return;
        }
        self::$schemaInitialized = true;

        $pdo = self::db()->getConnection();

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_kop` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL DEFAULT 'sekolah',
                `unit_nama` VARCHAR(50) NOT NULL,
                `kode_unit` VARCHAR(30) NOT NULL DEFAULT 'BIP',
                `baris_1` VARCHAR(200) NOT NULL DEFAULT 'YAYASAN BINA INSAN PALU',
                `baris_2` VARCHAR(200) NOT NULL DEFAULT 'SEKOLAH ISLAM TERPADU BINA INSAN PALU',
                `sub_judul` VARCHAR(255) DEFAULT NULL,
                `alamat` TEXT DEFAULT NULL,
                `kontak` VARCHAR(255) DEFAULT NULL,
                `logo_kiri` VARCHAR(255) DEFAULT NULL,
                `logo_kanan` VARCHAR(255) DEFAULT NULL,
                `penandatangan_nama` VARCHAR(150) DEFAULT NULL,
                `penandatangan_jabatan` VARCHAR(150) DEFAULT NULL,
                `penandatangan_niy` VARCHAR(60) DEFAULT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_scope_unit` (`scope`, `unit_nama`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_jenis` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL DEFAULT 'sekolah',
                `kode_surat` VARCHAR(30) NOT NULL,
                `nama_jenis` VARCHAR(120) NOT NULL,
                `format_nomor` VARCHAR(120) NOT NULL DEFAULT '{no}/{kode}/{unit}/{romawi}/{tahun}',
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_scope_kode` (`scope`, `kode_surat`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_surat` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL DEFAULT 'sekolah',
                `arah` ENUM('masuk','keluar') NOT NULL DEFAULT 'masuk',
                `unit_nama` VARCHAR(50) NOT NULL DEFAULT 'Yayasan',
                `jenis_id` INT(11) DEFAULT NULL,
                `kode_surat` VARCHAR(30) DEFAULT NULL,
                `nomor_urut` INT(11) DEFAULT NULL,
                `nomor_surat` VARCHAR(120) NOT NULL,
                `tanggal_surat` DATE NOT NULL,
                `tanggal_diterima` DATE DEFAULT NULL,
                `pengirim` VARCHAR(180) DEFAULT NULL,
                `tujuan` VARCHAR(180) DEFAULT NULL,
                `perihal` VARCHAR(255) NOT NULL,
                `sifat_surat` ENUM('Biasa','Penting','Segera','Rahasia') NOT NULL DEFAULT 'Biasa',
                `isi_ringkas` TEXT DEFAULT NULL,
                `disposisi` TEXT DEFAULT NULL,
                `penandatangan` VARCHAR(150) DEFAULT NULL,
                `lampiran_ket` VARCHAR(150) DEFAULT NULL,
                `file_lampiran` VARCHAR(255) DEFAULT NULL,
                `status_surat` ENUM('Diterima','Diproses','Draft','Terkirim','Arsip') NOT NULL DEFAULT 'Arsip',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_scope_arah` (`scope`, `arah`),
                KEY `idx_tanggal` (`tanggal_surat`),
                KEY `idx_unit` (`unit_nama`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Pastikan tabel pengaturan tersedia sebelum pengecekan kolom tambahan
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_pengaturan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL,
                `tahun_aktif` INT(4) NOT NULL DEFAULT 2026,
                `templates_seeded` TINYINT(1) NOT NULL DEFAULT 0,
                `kepsek_perm_seeded` TINYINT(1) NOT NULL DEFAULT 0,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_pengaturan_scope` (`scope`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Kolom tambahan idempoten untuk KOP gambar, Cap unit, Template Surat Keluar, dan Approval + TTD Kepala Sekolah
        $extraCols = [
            'persuratan_kop' => [
                'kop_gambar' => 'VARCHAR(255) DEFAULT NULL AFTER `logo_kanan`',
                'cap_gambar' => 'VARCHAR(255) DEFAULT NULL AFTER `kop_gambar`',
            ],
            'persuratan_surat' => [
                'template_id'          => 'INT(11) DEFAULT NULL AFTER `jenis_id`',
                'template_values_json' => 'LONGTEXT DEFAULT NULL AFTER `isi_ringkas`',
                'custom_layout_json'   => 'LONGTEXT DEFAULT NULL AFTER `template_values_json`',
                'ttd_mode'             => "ENUM('kepsek','manual') NOT NULL DEFAULT 'kepsek' AFTER `penandatangan`",
                'penandatangan_jabatan'=> 'VARCHAR(150) DEFAULT NULL AFTER `ttd_mode`',
                'penandatangan_niy'    => 'VARCHAR(60) DEFAULT NULL AFTER `penandatangan_jabatan`',
                'approval_status'      => "ENUM('none','pending','approved','rejected') NOT NULL DEFAULT 'none' AFTER `status_surat`",
                'approval_token'       => 'VARCHAR(80) DEFAULT NULL AFTER `approval_status`',
                'approver_pegawai_id'  => 'INT(11) DEFAULT NULL AFTER `approval_token`',
                'approver_nama'        => 'VARCHAR(150) DEFAULT NULL AFTER `approver_pegawai_id`',
                'approver_jabatan'     => 'VARCHAR(150) DEFAULT NULL AFTER `approver_nama`',
                'approver_niy'         => 'VARCHAR(60) DEFAULT NULL AFTER `approver_jabatan`',
                'ttd_gambar'           => 'VARCHAR(255) DEFAULT NULL AFTER `approver_niy`',
                'approved_at'          => 'DATETIME DEFAULT NULL AFTER `ttd_gambar`',
                'wa_notified_at'       => 'DATETIME DEFAULT NULL AFTER `approved_at`',
                'wa_notify_status'     => 'VARCHAR(150) DEFAULT NULL AFTER `wa_notified_at`',
                'approval_note'        => 'VARCHAR(255) DEFAULT NULL AFTER `wa_notify_status`',
            ],
            'persuratan_pengaturan' => [
                'templates_seeded'   => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `tahun_aktif`',
                'kepsek_perm_seeded' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `templates_seeded`',
            ],
        ];
        foreach ($extraCols as $tbl => $cols) {
            foreach ($cols as $col => $def) {
                try {
                    $chk = $pdo->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'")->fetchAll();
                    if (empty($chk)) {
                        $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
                    }
                } catch (Throwable $e) {}
            }
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_template` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL DEFAULT 'sekolah',
                `unit_nama` VARCHAR(50) DEFAULT NULL,
                `jenis_id` INT(11) DEFAULT NULL,
                `target_source` ENUM('none','siswa','pegawai') NOT NULL DEFAULT 'none',
                `nama_template` VARCHAR(150) NOT NULL,
                `deskripsi` VARCHAR(255) DEFAULT NULL,
                `default_perihal` VARCHAR(255) DEFAULT NULL,
                `default_lampiran` VARCHAR(150) DEFAULT NULL,
                `isi_template` MEDIUMTEXT NOT NULL,
                `fields_json` LONGTEXT DEFAULT NULL,
                `layout_json` LONGTEXT DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_tpl_scope` (`scope`),
                KEY `idx_tpl_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        try {
            $chkTplSrc = $pdo->query("SHOW COLUMNS FROM `persuratan_template` LIKE 'target_source'")->fetchAll();
            if (empty($chkTplSrc)) {
                $pdo->exec("ALTER TABLE `persuratan_template` ADD COLUMN `target_source` ENUM('none','siswa','pegawai') NOT NULL DEFAULT 'none' AFTER `jenis_id`");
                $pdo->exec("UPDATE `persuratan_template` SET `target_source` = 'siswa' WHERE `target_source` = 'none' AND (LOWER(`nama_template`) LIKE '%siswa%' OR `fields_json` LIKE '%\"nama_siswa\"%')");
                $pdo->exec("UPDATE `persuratan_template` SET `target_source` = 'pegawai' WHERE `target_source` = 'none' AND (LOWER(`nama_template`) LIKE '%guru%' OR LOWER(`nama_template`) LIKE '%pegawai%' OR `fields_json` LIKE '%\"nama_pegawai\"%')");
            }
        } catch (Throwable $e) {}

        // Backfill jenis_id pada template yang belum di-link (misal Surat Keterangan -> KET) & nomor_urut surat keluar
        try {
            $unlinkedTpls = $pdo->query("SELECT id, scope, nama_template, default_perihal, layout_json FROM `persuratan_template` WHERE jenis_id IS NULL")->fetchAll();
            if (!empty($unlinkedTpls)) {
                $updTplJenis = $pdo->prepare("UPDATE `persuratan_template` SET jenis_id = ? WHERE id = ?");
                foreach ($unlinkedTpls as $ut) {
                    $hay = (string)($ut['nama_template'] ?? '') . ' ' . (string)($ut['default_perihal'] ?? '') . ' ' . (string)($ut['layout_json'] ?? '');
                    $matchedJenisId = self::inferJenisIdFromText((string)$ut['scope'], $hay);
                    if ($matchedJenisId !== null) {
                        $updTplJenis->execute([$matchedJenisId, (int)$ut['id']]);
                    }
                }
            }
            $missingUrut = $pdo->query("SELECT id, nomor_surat FROM `persuratan_surat` WHERE arah = 'keluar' AND (nomor_urut IS NULL OR nomor_urut <= 0)")->fetchAll();
            if (!empty($missingUrut)) {
                $updUrut = $pdo->prepare("UPDATE `persuratan_surat` SET nomor_urut = ? WHERE id = ?");
                foreach ($missingUrut as $mu) {
                    $parsed = self::extractNomorUrutFromNomor((string)($mu['nomor_surat'] ?? ''));
                    if ($parsed !== null) {
                        $updUrut->execute([$parsed, (int)$mu['id']]);
                    }
                }
            }
        } catch (Throwable $e) {}

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `persuratan_tahun` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `scope` ENUM('yayasan','sekolah') NOT NULL,
                `tahun` INT(4) NOT NULL,
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_scope_tahun` (`scope`, `tahun`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::seedDefaults();
        self::ensureModulesAndPermissions();
    }

    private static function seedDefaults(): void
    {
        $kopDefaults = [
            ['yayasan', 'Yayasan', 'YYS-BIP', 'YAYASAN BINA INSAN PALU', 'PENGURUS YAYASAN BINA INSAN PALU', 'Lembaga Pendidikan & Dakwah Islam Terpadu', 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu', 'Telp: (0451) 481-999 | Email: yayasan@binainsanpalu.sch.id', 'Ketua Yayasan Bina Insan Palu'],
            ['sekolah', 'PAUD', 'PAUD-BIP', 'YAYASAN BINA INSAN PALU', 'PAUD ISLAM TERPADU BINA INSAN PALU', 'Kelompok Bermain & Taman Kanak-Kanak Islam Terpadu', 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu', 'Telp: (0451) 481-999 | Email: paud@binainsanpalu.sch.id', 'Kepala PAUD IT Bina Insan Palu'],
            ['sekolah', 'SD', 'SD-BIP', 'YAYASAN BINA INSAN PALU', 'SD ISLAM TERPADU BINA INSAN PALU', 'Sekolah Dasar Islam Terpadu Terakreditasi A', 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu', 'Telp: (0451) 481-999 | Email: sd@binainsanpalu.sch.id', 'Kepala SD IT Bina Insan Palu'],
            ['sekolah', 'SMP', 'SMP-BIP', 'YAYASAN BINA INSAN PALU', 'SMP ISLAM TERPADU BINA INSAN PALU', 'Sekolah Menengah Pertama Islam Terpadu', 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu', 'Telp: (0451) 481-999 | Email: smp@binainsanpalu.sch.id', 'Kepala SMP IT Bina Insan Palu'],
            ['sekolah', 'SMA', 'SMA-BIP', 'YAYASAN BINA INSAN PALU', 'SMA ISLAM TERPADU BINA INSAN PALU', 'Sekolah Menengah Atas Islam Terpadu', 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu', 'Telp: (0451) 481-999 | Email: sma@binainsanpalu.sch.id', 'Kepala SMA IT Bina Insan Palu'],
        ];

        $stmtKop = self::db()->getConnection()->prepare("
            INSERT IGNORE INTO `persuratan_kop`
            (`scope`, `unit_nama`, `kode_unit`, `baris_1`, `baris_2`, `sub_judul`, `alamat`, `kontak`, `penandatangan_jabatan`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($kopDefaults as $kd) {
            $stmtKop->execute($kd);
        }

        $curYear = (int)date('Y');
        $stmtCfg = self::db()->getConnection()->prepare("
            INSERT IGNORE INTO `persuratan_pengaturan` (`scope`, `tahun_aktif`) VALUES (?, ?)
        ");
        $stmtCfg->execute(['yayasan', $curYear]);
        $stmtCfg->execute(['sekolah', $curYear]);

        // Seed tahun default jika belum ada tahun pada scope masing-masing
        $pdo = self::db()->getConnection();
        foreach (['yayasan', 'sekolah'] as $sc) {
            $cntRow = self::db()->find("SELECT COUNT(*) as c FROM `persuratan_tahun` WHERE scope = ?", [$sc]);
            if ((int)($cntRow['c'] ?? 0) === 0) {
                $cfgRow = self::db()->find("SELECT tahun_aktif FROM `persuratan_pengaturan` WHERE scope = ? LIMIT 1", [$sc]);
                $initYr = (int)($cfgRow['tahun_aktif'] ?? $curYear);
                if ($initYr < 2000 || $initYr > 2100) $initYr = $curYear;
                $pdo->prepare("
                    INSERT IGNORE INTO `persuratan_tahun` (`scope`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `is_active`)
                    VALUES (?, ?, ?, ?, 1)
                ")->execute([$sc, $initYr, sprintf('%04d-01-01', $initYr), sprintf('%04d-12-31', $initYr)]);
            }
        }

        $jenisDefaults = [
            ['SK', 'Surat Keputusan', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Keputusan resmi pimpinan / yayasan'],
            ['ST', 'Surat Tugas', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Penugasan pegawai / guru / panitia'],
            ['UND', 'Surat Undangan', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Undangan rapat, kegiatan, atau wali murid'],
            ['SP', 'Surat Pengantar / Permohonan', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Permohonan izin, kerjasama, atau pengantar resmi'],
            ['SE', 'Surat Edaran', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Pemberitahuan / edaran umum'],
            ['KET', 'Surat Keterangan', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Keterangan aktif, siswa, atau pegawai'],
            ['MOU', 'Nota Kesepahaman / Kerjasama', '{no}/{kode}/{unit}/{romawi}/{tahun}', 'Perjanjian kerjasama antar lembaga'],
        ];

        $stmtJenis = self::db()->getConnection()->prepare("
            INSERT IGNORE INTO `persuratan_jenis` (`scope`, `kode_surat`, `nama_jenis`, `format_nomor`, `keterangan`)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach (['yayasan', 'sekolah'] as $sc) {
            foreach ($jenisDefaults as $jd) {
                $stmtJenis->execute([$sc, $jd[0], $jd[1], $jd[2], $jd[3]]);
            }
        }

        self::seedDefaultTemplates();
    }

    public static function ensureModulesAndPermissions(): void
    {
        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>';

            $mods = [
                [
                    'slug' => 'persuratan-yayasan',
                    'name' => 'Persuratan Yayasan',
                    'desc' => 'Administrasi surat masuk, surat keluar, arsip data surat, KOP, jenis & kode surat Yayasan.',
                    'group' => 'Administrasi',
                    'color' => '#0284c7',
                    'route' => '/persuratan-yayasan',
                    'sort' => 24,
                    'perms' => [
                        ['persuratan_yayasan.dashboard',        'Dashboard Persuratan Yayasan'],
                        ['persuratan_yayasan.masuk.view',       'Lihat Surat Masuk Yayasan'],
                        ['persuratan_yayasan.masuk.create',     'Input Surat Masuk Yayasan'],
                        ['persuratan_yayasan.masuk.update',     'Edit Surat Masuk & Disposisi'],
                        ['persuratan_yayasan.masuk.delete',     'Hapus Surat Masuk Yayasan'],
                        ['persuratan_yayasan.masuk.approve',    'Verifikasi & Disposisi Masuk'],
                        ['persuratan_yayasan.keluar.view',      'Lihat Surat Keluar Yayasan'],
                        ['persuratan_yayasan.keluar.create',    'Buat Surat Keluar Yayasan'],
                        ['persuratan_yayasan.keluar.update',    'Edit Surat Keluar Yayasan'],
                        ['persuratan_yayasan.keluar.delete',    'Hapus Surat Keluar Yayasan'],
                        ['persuratan_yayasan.keluar.approve',   'Verifikasi & Approve Surat Keluar'],
                        ['persuratan_yayasan.keluar.export',    'Cetak Surat Keluar Yayasan'],
                        ['persuratan_yayasan.template.view',    'Lihat Template Surat Yayasan'],
                        ['persuratan_yayasan.template.create',  'Tambah Template Surat Yayasan'],
                        ['persuratan_yayasan.template.update',  'Edit Template Surat Yayasan'],
                        ['persuratan_yayasan.template.delete',  'Hapus Template Surat Yayasan'],
                        ['persuratan_yayasan.data.view',        'Lihat Arsip Data Surat Yayasan'],
                        ['persuratan_yayasan.data.export',      'Ekspor Buku Agenda Surat'],
                        ['persuratan_yayasan.pengaturan.view',  'Lihat Pengaturan Persuratan'],
                        ['persuratan_yayasan.pengaturan.update','Ubah Pengaturan KOP & Kode Surat'],
                    ]
                ],
                [
                    'slug' => 'persuratan-sekolah',
                    'name' => 'Persuratan Sekolah',
                    'desc' => 'Administrasi surat masuk, surat keluar, arsip data surat, KOP tiap unit (PAUD/SD/SMP/SMA), jenis & kode surat.',
                    'group' => 'Administrasi',
                    'color' => '#059669',
                    'route' => '/persuratan-sekolah',
                    'sort' => 25,
                    'perms' => [
                        ['persuratan_sekolah.dashboard',        'Dashboard Persuratan Sekolah'],
                        ['persuratan_sekolah.masuk.view',       'Lihat Surat Masuk Sekolah'],
                        ['persuratan_sekolah.masuk.create',     'Input Surat Masuk Sekolah'],
                        ['persuratan_sekolah.masuk.update',     'Edit Surat Masuk & Disposisi'],
                        ['persuratan_sekolah.masuk.delete',     'Hapus Surat Masuk Sekolah'],
                        ['persuratan_sekolah.masuk.approve',    'Verifikasi & Disposisi Masuk'],
                        ['persuratan_sekolah.keluar.view',      'Lihat Surat Keluar Sekolah'],
                        ['persuratan_sekolah.keluar.create',    'Buat Surat Keluar Sekolah'],
                        ['persuratan_sekolah.keluar.update',    'Edit Surat Keluar Sekolah'],
                        ['persuratan_sekolah.keluar.delete',    'Hapus Surat Keluar Sekolah'],
                        ['persuratan_sekolah.keluar.approve',   'Verifikasi & Approve Surat Keluar'],
                        ['persuratan_sekolah.keluar.export',    'Cetak Surat Keluar Sekolah'],
                        ['persuratan_sekolah.template.view',    'Lihat Template Surat Sekolah'],
                        ['persuratan_sekolah.template.create',  'Tambah Template Surat Sekolah'],
                        ['persuratan_sekolah.template.update',  'Edit Template Surat Sekolah'],
                        ['persuratan_sekolah.template.delete',  'Hapus Template Surat Sekolah'],
                        ['persuratan_sekolah.data.view',        'Lihat Arsip Data Surat Sekolah'],
                        ['persuratan_sekolah.data.export',      'Ekspor Buku Agenda Surat'],
                        ['persuratan_sekolah.pengaturan.view',  'Lihat Pengaturan Persuratan'],
                        ['persuratan_sekolah.pengaturan.update','Ubah Pengaturan KOP & Kode Surat'],
                    ]
                ],
            ];

            $adminRoleIds = $pdo->query("SELECT id FROM roles WHERE LOWER(name) IN ('super admin','admin','operator')")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($mods as $m) {
                $modRow = self::db()->find("SELECT id, module_group FROM modules WHERE slug = ? LIMIT 1", [$m['slug']]);
                if (!$modRow) {
                    self::db()->query(
                        "INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())",
                        [$m['name'], $m['slug'], $m['desc'], $m['group'], $iconSvg, $m['color'], $m['route'], $m['sort']]
                    );
                    $modId = (int)self::db()->lastInsertId();
                } else {
                    $modId = (int)$modRow['id'];
                    if (($modRow['module_group'] ?? '') !== $m['group']) {
                        self::db()->query("UPDATE modules SET module_group = ? WHERE id = ?", [$m['group'], $modId]);
                    }
                }

                foreach ($m['perms'] as [$permSlug, $permName]) {
                    $pRow = self::db()->find("SELECT id, module_id FROM permissions WHERE slug = ? LIMIT 1", [$permSlug]);
                    if (!$pRow) {
                        self::db()->query(
                            "INSERT INTO permissions (name, slug, description, module_id, created_at) VALUES (?, ?, ?, ?, NOW())",
                            [$permName, $permSlug, $permName, $modId]
                        );
                        $permId = (int)self::db()->lastInsertId();
                    } else {
                        $permId = (int)$pRow['id'];
                        if ((int)($pRow['module_id'] ?? 0) !== $modId) {
                            self::db()->query("UPDATE permissions SET module_id = ? WHERE id = ?", [$modId, $permId]);
                        }
                    }

                    try {
                        self::db()->query("INSERT IGNORE INTO module_permissions (module_id, permission_id) VALUES (?, ?)", [$modId, $permId]);
                    } catch (Throwable $e) {}

                    foreach ($adminRoleIds as $rid) {
                        self::db()->query(
                            "INSERT IGNORE INTO role_permissions (role_id, permission_id, granted_at) VALUES (?, ?, NOW())",
                            [(int)$rid, $permId]
                        );
                    }
                }
            }

            // Sekali saja: berikan akses melihat & approve Persuratan Sekolah kepada peran Kepala Sekolah
            $cfgSekolah = self::db()->find("SELECT kepsek_perm_seeded FROM `persuratan_pengaturan` WHERE scope = 'sekolah' LIMIT 1");
            if (!$cfgSekolah || (int)($cfgSekolah['kepsek_perm_seeded'] ?? 0) === 0) {
                $kepsekPermRows = self::db()->findAll("SELECT id FROM permissions WHERE slug IN ('persuratan_sekolah.dashboard','persuratan_sekolah.masuk.view','persuratan_sekolah.keluar.view','persuratan_sekolah.keluar.approve','persuratan_sekolah.data.view')");
                if (!empty($kepsekPermRows)) {
                    $kepsekRoleIds = $pdo->query("
                        SELECT id FROM roles
                        WHERE (LOWER(slug) LIKE '%kepala%' OR LOWER(slug) LIKE '%kepsek%' OR LOWER(name) LIKE '%kepala sekolah%' OR LOWER(name) LIKE '%kepala paud%' OR LOWER(name) LIKE '%kepsek%')
                          AND LOWER(slug) NOT LIKE '%wakil%' AND LOWER(name) NOT LIKE '%wakil%'
                    ")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($kepsekRoleIds as $krid) {
                        foreach ($kepsekPermRows as $kpr) {
                            self::db()->query(
                                "INSERT IGNORE INTO role_permissions (role_id, permission_id, granted_at) VALUES (?, ?, NOW())",
                                [(int)$krid, (int)$kpr['id']]
                            );
                        }
                    }
                    self::db()->query("UPDATE `persuratan_pengaturan` SET kepsek_perm_seeded = 1 WHERE scope = 'sekolah'");
                }
            }
        } catch (Throwable $e) {
            // Non-fatal if RBAC tables differ
        }
    }

    public static function getUnitsForScope(string $scope): array
    {
        if ($scope === 'yayasan') {
            return ['Yayasan'];
        }
        $all = ['PAUD', 'SD', 'SMP', 'SMA'];
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $filtered = array_values(array_filter($all, fn($u) => Auth::canAccessJenjang($u)));
            return !empty($filtered) ? $filtered : $all;
        }
        return $all;
    }

    public static function getTahunAktif(string $scope): int
    {
        self::ensureSchema();
        $row = self::db()->find("SELECT tahun FROM `persuratan_tahun` WHERE scope = ? AND is_active = 1 LIMIT 1", [$scope]);
        if ($row && (int)$row['tahun'] >= 2000) {
            return (int)$row['tahun'];
        }
        $cfg = self::db()->find("SELECT tahun_aktif FROM `persuratan_pengaturan` WHERE scope = ? LIMIT 1", [$scope]);
        $yr = (int)($cfg['tahun_aktif'] ?? 0);
        return ($yr >= 2000 && $yr <= 2100) ? $yr : (int)date('Y');
    }

    public static function getTahunList(string $scope): array
    {
        self::ensureSchema();
        return self::db()->findAll("
            SELECT t.*,
                   (SELECT COUNT(*) FROM `persuratan_surat` s
                    WHERE s.scope = t.scope AND s.tanggal_surat BETWEEN t.tanggal_mulai AND t.tanggal_selesai) as total_surat
            FROM `persuratan_tahun` t
            WHERE t.scope = ?
            ORDER BY t.tahun DESC
        ", [$scope]);
    }

    public static function storeTahun(string $scope, int $tahun): int
    {
        self::ensureSchema();
        if ($tahun < 2000 || $tahun > 2100) {
            throw new Exception('Tahun harus antara 2000 s/d 2100.');
        }
        $exists = self::db()->find("SELECT id FROM `persuratan_tahun` WHERE scope = ? AND tahun = ? LIMIT 1", [$scope, $tahun]);
        if ($exists) {
            throw new Exception('Tahun ' . $tahun . ' sudah terdaftar.');
        }
        $cnt = self::db()->find("SELECT COUNT(*) as c FROM `persuratan_tahun` WHERE scope = ?", [$scope]);
        $isActive = ((int)($cnt['c'] ?? 0) === 0) ? 1 : 0;

        self::db()->query("
            INSERT INTO `persuratan_tahun` (`scope`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `is_active`)
            VALUES (?, ?, ?, ?, ?)
        ", [$scope, $tahun, sprintf('%04d-01-01', $tahun), sprintf('%04d-12-31', $tahun), $isActive]);

        return (int)self::db()->lastInsertId();
    }

    public static function activateTahun(string $scope, int $id): int
    {
        self::ensureSchema();
        $row = self::db()->find("SELECT * FROM `persuratan_tahun` WHERE id = ? AND scope = ? LIMIT 1", [$id, $scope]);
        if (!$row) {
            throw new Exception('Data tahun tidak ditemukan.');
        }
        self::db()->query("UPDATE `persuratan_tahun` SET `is_active` = 0 WHERE `scope` = ?", [$scope]);
        self::db()->query("UPDATE `persuratan_tahun` SET `is_active` = 1 WHERE `id` = ? AND `scope` = ?", [$id, $scope]);
        self::saveTahunAktif($scope, (int)$row['tahun']);
        return (int)$row['tahun'];
    }

    public static function deleteTahun(string $scope, int $id): bool
    {
        self::ensureSchema();
        $row = self::db()->find("SELECT * FROM `persuratan_tahun` WHERE id = ? AND scope = ? LIMIT 1", [$id, $scope]);
        if (!$row) {
            throw new Exception('Data tahun tidak ditemukan.');
        }
        if ((int)$row['is_active'] === 1) {
            throw new Exception('Tahun yang sedang aktif tidak dapat dihapus.');
        }
        self::db()->query("DELETE FROM `persuratan_tahun` WHERE id = ? AND scope = ?", [$id, $scope]);
        return true;
    }

    public static function saveTahunAktif(string $scope, int $tahun): bool
    {
        self::ensureSchema();
        if ($tahun < 2000 || $tahun > 2100) {
            throw new Exception('Tahun aktif harus antara 2000 s/d 2100.');
        }
        self::db()->query("
            INSERT INTO `persuratan_pengaturan` (`scope`, `tahun_aktif`)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE `tahun_aktif` = VALUES(`tahun_aktif`)
        ", [$scope, $tahun]);
        return true;
    }

    public static function getDashboardStats(string $scope, ?int $tahun = null): array
    {
        self::ensureSchema();
        $tahun = $tahun ?: self::getTahunAktif($scope);
        $tglStart = sprintf('%04d-01-01', $tahun);
        $tglEnd   = sprintf('%04d-12-31', $tahun);
        $units = self::getUnitsForScope($scope);
        $placeholders = implode(',', array_fill(0, count($units), '?'));
        $params = array_merge([$scope], $units, [$tglStart, $tglEnd]);

        $row = self::db()->find("
            SELECT
                COUNT(*) AS total_surat,
                SUM(CASE WHEN arah = 'masuk' THEN 1 ELSE 0 END) AS total_masuk,
                SUM(CASE WHEN arah = 'keluar' THEN 1 ELSE 0 END) AS total_keluar,
                SUM(CASE WHEN DATE_FORMAT(tanggal_surat, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN 1 ELSE 0 END) AS bulan_ini,
                SUM(CASE WHEN arah = 'masuk' AND status_surat IN ('Diterima','Diproses') THEN 1 ELSE 0 END) AS masuk_pending
            FROM `persuratan_surat`
            WHERE scope = ? AND unit_nama IN ($placeholders)
              AND tanggal_surat BETWEEN ? AND ?
        ", $params) ?: [];

        $byUnit = self::db()->findAll("
            SELECT unit_nama,
                   SUM(CASE WHEN arah = 'masuk' THEN 1 ELSE 0 END) AS masuk,
                   SUM(CASE WHEN arah = 'keluar' THEN 1 ELSE 0 END) AS keluar,
                   COUNT(*) AS total
            FROM `persuratan_surat`
            WHERE scope = ? AND unit_nama IN ($placeholders)
              AND tanggal_surat BETWEEN ? AND ?
            GROUP BY unit_nama
            ORDER BY total DESC
        ", $params);

        $byJenis = self::db()->findAll("
            SELECT COALESCE(NULLIF(j.nama_jenis, ''), NULLIF(s.kode_surat, ''), 'Umum') AS jenis_label,
                   COALESCE(s.kode_surat, j.kode_surat, '-') AS kode,
                   COUNT(*) AS total
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE s.scope = ? AND s.unit_nama IN ($placeholders)
              AND s.tanggal_surat BETWEEN ? AND ?
            GROUP BY jenis_label, kode
            ORDER BY total DESC
            LIMIT 8
        ", $params);

        $recent = self::db()->findAll("
            SELECT s.*, j.nama_jenis
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE s.scope = ? AND s.unit_nama IN ($placeholders)
              AND s.tanggal_surat BETWEEN ? AND ?
            ORDER BY s.tanggal_surat DESC, s.id DESC
            LIMIT 8
        ", $params);

        return [
            'tahun_aktif'   => $tahun,
            'total_surat'   => (int)($row['total_surat'] ?? 0),
            'total_masuk'   => (int)($row['total_masuk'] ?? 0),
            'total_keluar'  => (int)($row['total_keluar'] ?? 0),
            'bulan_ini'     => (int)($row['bulan_ini'] ?? 0),
            'masuk_pending' => (int)($row['masuk_pending'] ?? 0),
            'by_unit'       => $byUnit,
            'by_jenis'      => $byJenis,
            'recent'        => $recent,
        ];
    }

    public static function getSuratList(string $scope, array $filters = []): array
    {
        self::ensureSchema();
        $units = self::getUnitsForScope($scope);
        $placeholders = implode(',', array_fill(0, count($units), '?'));

        $where = ["s.scope = ?", "s.unit_nama IN ($placeholders)"];
        $params = array_merge([$scope], $units);

        $tahunFilter = trim((string)($filters['tahun'] ?? ''));
        if ($tahunFilter !== 'all') {
            $yr = ($tahunFilter !== '' && ctype_digit($tahunFilter)) ? (int)$tahunFilter : self::getTahunAktif($scope);
            $where[] = "s.tanggal_surat BETWEEN ? AND ?";
            $params[] = sprintf('%04d-01-01', $yr);
            $params[] = sprintf('%04d-12-31', $yr);
        }

        if (!empty($filters['arah']) && in_array($filters['arah'], ['masuk', 'keluar'], true)) {
            $where[] = "s.arah = ?";
            $params[] = $filters['arah'];
        }
        if (!empty($filters['unit_nama'])) {
            $where[] = "s.unit_nama = ?";
            $params[] = trim((string)$filters['unit_nama']);
        }
        if (!empty($filters['jenis_id'])) {
            $where[] = "s.jenis_id = ?";
            $params[] = (int)$filters['jenis_id'];
        }
        if (!empty($filters['start_date'])) {
            $where[] = "s.tanggal_surat >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = "s.tanggal_surat <= ?";
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(s.nomor_surat LIKE ? OR s.perihal LIKE ? OR s.pengirim LIKE ? OR s.tujuan LIKE ? OR s.kode_surat LIKE ?)";
            array_push($params, $term, $term, $term, $term, $term);
        }

        $whereSql = implode(' AND ', $where);
        return self::db()->findAll("
            SELECT s.*, j.nama_jenis
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE $whereSql
            ORDER BY s.tanggal_surat DESC, s.id DESC
            LIMIT 500
        ", $params);
    }

    public static function getSuratById(int $id): ?array
    {
        self::ensureSchema();
        return self::db()->find("
            SELECT s.*, j.nama_jenis
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE s.id = ? LIMIT 1
        ", [$id]) ?: null;
    }

    public static function extractNomorUrutFromNomor(string $nomorSurat): ?int
    {
        $clean = trim($nomorSurat);
        if ($clean === '') return null;
        // Format paling umum: diawali angka urut seperti "001/SK/SD-BIP/XII/2026" atau "001.A/..."
        if (preg_match('/^0*([1-9][0-9]{0,4})(?=\D|$)/', $clean, $m)) {
            $n = (int)$m[1];
            if ($n < 1990 || $n > 2100) return $n;
        }
        // Angka urut di antara tanda garis miring: "SK/001/SD-BIP/XII/2026"
        if (preg_match('/(?:^|\/)\s*0*([1-9][0-9]{0,4})\s*(?=\/|$)/', $clean, $m)) {
            $n = (int)$m[1];
            if ($n < 1990 || $n > 2100) return $n;
        }
        // Format berawalan kode/titik/strip/spasi: "B-001/...", "SK.001/...", "No. 001/..."
        if (preg_match_all('/(?:^|[\s\/\.\-:])0*([1-9][0-9]{0,4})(?=[\s\/\.\-:]|$)/', $clean, $matches)) {
            foreach ($matches[1] as $rawNum) {
                $n = (int)$rawNum;
                if ($n > 0 && ($n < 1990 || $n > 2100)) {
                    return $n;
                }
            }
        }
        return null;
    }

    /**
     * Normalisasi kunci unit untuk pencocokan alias unit (misal SD <-> SDIT / SD IT / SD-BIP)
     */
    public static function normalizeUnitKey(string $unitNama): string
    {
        $u = strtoupper(trim($unitNama));
        if ($u === '' || str_contains($u, 'YAYASAN') || str_contains($u, 'YBIP') || str_contains($u, 'YYS')) {
            return 'YAYASAN';
        }
        if (preg_match('/^(PAUD|TK|KB)\b/', $u) || str_contains($u, 'PAUD')) return 'PAUD';
        if (preg_match('/^SD(?:\s*IT|IT|\-|\b)/', $u)) return 'SD';
        if (preg_match('/^SMP(?:\s*IT|IT|\-|\b)/', $u)) return 'SMP';
        if (preg_match('/^SMA(?:\s*IT|IT|\-|\b)/', $u)) return 'SMA';
        return $u;
    }

    private static function inferJenisIdFromText(string $scope, string $text): ?int
    {
        $lower = strtolower(trim($text));
        if ($lower === '') return null;

        $jenisRows = self::db()->findAll("SELECT id, kode_surat, nama_jenis FROM `persuratan_jenis` WHERE scope = ? AND is_active = 1", [$scope]);
        if (empty($jenisRows)) return null;

        $kodeMap = [];
        foreach ($jenisRows as $jr) {
            $kodeMap[strtoupper(trim((string)$jr['kode_surat']))] = (int)$jr['id'];
            $nama = strtolower(trim((string)$jr['nama_jenis']));
            if ($nama !== '' && str_contains($lower, $nama)) {
                return (int)$jr['id'];
            }
        }

        $keywordToKode = [
            'keterangan'  => 'KET',
            'surat tugas' => 'ST',
            'penugasan'   => 'ST',
            'undangan'    => 'UND',
            'keputusan'   => 'SK',
            'edaran'      => 'SE',
            'permohonan'  => 'SP',
            'pengantar'   => 'SP',
            'kesepahaman' => 'MOU',
            'kerjasama'   => 'MOU',
            'mou'         => 'MOU',
        ];
        foreach ($keywordToKode as $kw => $kode) {
            if (str_contains($lower, $kw) && isset($kodeMap[$kode])) {
                return $kodeMap[$kode];
            }
        }
        return null;
    }

    public static function generateNomorSurat(string $scope, string $unitNama, ?int $jenisId, ?string $tanggal = null): array
    {
        self::ensureSchema();
        $ts = $tanggal ? strtotime($tanggal) : time();
        if ($ts === false) $ts = time();

        $tahun = date('Y', $ts);
        $bulan = (int)date('n', $ts);
        $romawiMap = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
        $romawi = $romawiMap[$bulan] ?? 'I';

        $kop = self::getKopByUnit($scope, $unitNama);
        $kodeUnit = $kop['kode_unit'] ?? strtoupper($unitNama);

        $jenis = $jenisId ? self::db()->find("SELECT * FROM `persuratan_jenis` WHERE id = ? AND scope = ? LIMIT 1", [$jenisId, $scope]) : null;
        if (!$jenis && $jenisId) {
            $jenis = self::db()->find("SELECT * FROM `persuratan_jenis` WHERE id = ? LIMIT 1", [$jenisId]);
        }
        $kodeSurat = strtoupper(trim((string)($jenis['kode_surat'] ?? 'SRT'))) ?: 'SRT';
        $format = trim((string)($jenis['format_nomor'] ?? '{no}/{kode}/{unit}/{romawi}/{tahun}')) ?: '{no}/{kode}/{unit}/{romawi}/{tahun}';

        $targetUnitKey = self::normalizeUnitKey($unitNama);
        $kodeUnitUp = strtoupper(trim((string)$kodeUnit));
        $tahunInt = (int)$tahun;
        $tahunAktif = self::getTahunAktif($scope);

        // Ambil rentang tahun dari persuratan_tahun (baik tahun dari tanggal surat maupun tahun aktif)
        $tahunRanges = self::db()->findAll("
            SELECT tahun, tanggal_mulai, tanggal_selesai, is_active
            FROM `persuratan_tahun`
            WHERE scope = ? AND (tahun = ? OR is_active = 1)
        ", [$scope, $tahunInt]);

        $rangeConds = ["YEAR(tanggal_surat) = ?", "nomor_surat LIKE ?"];
        $rangeParams = [$tahunInt, '%/' . $tahun];
        foreach ($tahunRanges as $tr) {
            if ((int)($tr['tahun'] ?? 0) === $tahunInt && !empty($tr['tanggal_mulai']) && !empty($tr['tanggal_selesai'])) {
                $rangeConds[] = "(tanggal_surat BETWEEN ? AND ?)";
                $rangeParams[] = $tr['tanggal_mulai'];
                $rangeParams[] = $tr['tanggal_selesai'];
            }
        }

        // Cocokkan scope ATAU kode_unit pada nomor_surat (antisipasi surat ber-kode SD-BIP yang tersimpan lintas scope)
        if ($kodeUnitUp !== '') {
            $scopeSql = "(scope = ? OR UPPER(nomor_surat) LIKE ?)";
            $scopeParams = [$scope, '%' . $kodeUnitUp . '%'];
        } else {
            $scopeSql = "scope = ?";
            $scopeParams = [$scope];
        }

        $queryByRange = function (array $conds, array $rParams) use ($scopeSql, $scopeParams): array {
            return self::db()->findAll("
                SELECT scope, unit_nama, nomor_urut, nomor_surat, tanggal_surat
                FROM `persuratan_surat`
                WHERE {$scopeSql}
                  AND arah = 'keluar'
                  AND (" . implode(' OR ', $conds) . ")
                ORDER BY id DESC
            ", array_merge($scopeParams, $rParams));
        };

        $existingRows = $queryByRange($rangeConds, $rangeParams);

        $evalRows = function (array $rows) use ($scope, $unitNama, $targetUnitKey, $kodeUnitUp): array {
            $maxNo = 0;
            $lastNomorSurat = '';
            $scopeMaxNo = 0;
            $scopeLastNomor = '';
            $scopeOtherUnit = '';

            foreach ($rows as $er) {
                $u = (int)($er['nomor_urut'] ?? 0);
                $noStr = trim((string)($er['nomor_surat'] ?? ''));
                $parsed = self::extractNomorUrutFromNomor($noStr);
                $effNo = max($u, (int)($parsed ?? 0));
                if ($effNo <= 0 && $noStr !== '') {
                    $effNo = 1;
                }

                $rowUnitNama = trim((string)($er['unit_nama'] ?? ''));
                $rowUnitKey = self::normalizeUnitKey($rowUnitNama);
                $noUp = strtoupper($noStr);
                $matchesUnit = ($scope === 'yayasan')
                    || (strtolower($rowUnitNama) === strtolower(trim($unitNama)))
                    || ($rowUnitKey === $targetUnitKey)
                    || ($kodeUnitUp !== '' && str_contains($noUp, $kodeUnitUp))
                    || ($targetUnitKey !== '' && (bool)preg_match('/\/' . preg_quote($targetUnitKey, '/') . '(?:IT|[\-\/\s]|$)/i', $noStr));

                if ($matchesUnit) {
                    if ($effNo > $maxNo) {
                        $maxNo = $effNo;
                        $lastNomorSurat = $noStr;
                    } elseif ($effNo === $maxNo && $lastNomorSurat === '' && $noStr !== '') {
                        $lastNomorSurat = $noStr;
                    }
                } else {
                    if ($effNo > $scopeMaxNo) {
                        $scopeMaxNo = $effNo;
                        $scopeLastNomor = $noStr;
                        $scopeOtherUnit = $rowUnitNama;
                    }
                }
            }
            return [$maxNo, $lastNomorSurat, $scopeMaxNo, $scopeLastNomor, $scopeOtherUnit];
        };

        [$maxNo, $lastNomorSurat, $scopeMaxNo, $scopeLastNomor, $scopeOtherUnit] = $evalRows($existingRows);

        // Jika di tahun tanggal belum ada surat keluar untuk unit ini, cek juga Tahun Aktif Persuratan (persuratan_tahun.is_active = 1)
        if ($maxNo === 0 && $tahunAktif > 0 && $tahunAktif !== $tahunInt) {
            $actConds = ["YEAR(tanggal_surat) = ?", "nomor_surat LIKE ?"];
            $actParams = [$tahunAktif, '%/' . $tahunAktif];
            foreach ($tahunRanges as $tr) {
                if ((int)($tr['is_active'] ?? 0) === 1 && !empty($tr['tanggal_mulai']) && !empty($tr['tanggal_selesai'])) {
                    $actConds[] = "(tanggal_surat BETWEEN ? AND ?)";
                    $actParams[] = $tr['tanggal_mulai'];
                    $actParams[] = $tr['tanggal_selesai'];
                }
            }
            $actRows = $queryByRange($actConds, $actParams);
            [$aMax, $aLast, $aScMax, $aScLast, $aScUnit] = $evalRows($actRows);
            if ($aMax > 0) {
                $maxNo = $aMax;
                $lastNomorSurat = $aLast;
            } elseif ($scopeMaxNo === 0 && $aScMax > 0) {
                $scopeMaxNo = $aScMax;
                $scopeLastNomor = $aScLast;
                $scopeOtherUnit = $aScUnit;
            }
        }

        $nextNo = $maxNo + 1;
        $noPadded = str_pad((string)$nextNo, 3, '0', STR_PAD_LEFT);

        $nomorSurat = strtr($format, [
            '{no}'     => $noPadded,
            '{kode}'   => $kodeSurat,
            '{unit}'   => $kodeUnit,
            '{romawi}' => $romawi,
            '{bulan}'  => date('m', $ts),
            '{tahun}'  => $tahun,
        ]);

        return [
            'nomor_urut'       => $nextNo,
            'kode_surat'       => $kodeSurat,
            'nomor_surat'      => $nomorSurat,
            'format_nomor'     => $format,
            'kode_unit'        => $kodeUnit,
            'last_nomor_surat' => $lastNomorSurat,
            'other_unit_max'   => $scopeMaxNo,
            'other_unit_last'  => $scopeLastNomor,
            'other_unit_nama'  => $scopeOtherUnit,
            'tahun_aktif'      => $tahunAktif,
        ];
    }

    private static function uploadFile(?array $file, string $subDir = 'persuratan'): ?string
    {
        if (!$file || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        $relDir = 'uploads/' . $subDir;
        $absDir = BASE_PATH . '/public/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        $filename = $subDir . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $absDir . '/' . $filename)) {
            return $relDir . '/' . $filename;
        }
        return null;
    }

    public static function saveSurat(string $scope, array $data, ?array $file = null, ?int $id = null): int
    {
        self::ensureSchema();
        $arah = ($data['arah'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
        $unitNama = trim((string)($data['unit_nama'] ?? ($scope === 'yayasan' ? 'Yayasan' : 'SD')));
        $jenisId = !empty($data['jenis_id']) ? (int)$data['jenis_id'] : null;
        $templateId = !empty($data['template_id']) ? (int)$data['template_id'] : null;
        $tanggalSurat = !empty($data['tanggal_surat']) ? $data['tanggal_surat'] : date('Y-m-d');
        $tanggalDiterima = !empty($data['tanggal_diterima']) ? $data['tanggal_diterima'] : null;
        $nomorSurat = trim((string)($data['nomor_surat'] ?? ''));
        $nomorUrut = !empty($data['nomor_urut']) ? (int)$data['nomor_urut'] : null;

        if ($jenisId === null && $templateId) {
            $tplJenis = self::db()->find("SELECT jenis_id, nama_template FROM `persuratan_template` WHERE id = ? LIMIT 1", [$templateId]);
            if ($tplJenis && !empty($tplJenis['jenis_id'])) {
                $jenisId = (int)$tplJenis['jenis_id'];
            } elseif ($tplJenis && !empty($tplJenis['nama_template'])) {
                $jenisId = self::inferJenisIdFromText($scope, (string)$tplJenis['nama_template']);
            }
        }

        $jenisRow = $jenisId ? self::db()->find("SELECT kode_surat FROM `persuratan_jenis` WHERE id = ? LIMIT 1", [$jenisId]) : null;
        $kodeSurat = trim((string)($jenisRow['kode_surat'] ?? ($data['kode_surat'] ?? '')));

        if ($arah === 'keluar') {
            if (!$id && $nomorSurat !== '') {
                $dup = self::db()->find("
                    SELECT id FROM `persuratan_surat`
                    WHERE scope = ? AND arah = 'keluar' AND LOWER(TRIM(nomor_surat)) = LOWER(TRIM(?))
                    LIMIT 1
                ", [$scope, $nomorSurat]);
                if ($dup) {
                    $gen = self::generateNomorSurat($scope, $unitNama, $jenisId, $tanggalSurat);
                    $nomorSurat = $gen['nomor_surat'];
                    $nomorUrut = $gen['nomor_urut'];
                    if ($kodeSurat === '') $kodeSurat = $gen['kode_surat'];
                }
            }

            if ($nomorSurat === '') {
                $gen = self::generateNomorSurat($scope, $unitNama, $jenisId, $tanggalSurat);
                $nomorSurat = $gen['nomor_surat'];
                $nomorUrut = $gen['nomor_urut'];
                if ($kodeSurat === '') $kodeSurat = $gen['kode_surat'];
            } else {
                $parsedUrut = self::extractNomorUrutFromNomor($nomorSurat);
                if ($parsedUrut !== null) {
                    $nomorUrut = $parsedUrut;
                } elseif ($nomorUrut === null && !$id) {
                    $gen = self::generateNomorSurat($scope, $unitNama, $jenisId, $tanggalSurat);
                    $nomorUrut = $gen['nomor_urut'];
                }
            }
        }

        $sifat = in_array($data['sifat_surat'] ?? '', ['Biasa','Penting','Segera','Rahasia'], true) ? $data['sifat_surat'] : 'Biasa';
        $statusDefault = $arah === 'masuk' ? 'Diterima' : 'Terkirim';
        $status = in_array($data['status_surat'] ?? '', ['Diterima','Diproses','Draft','Terkirim','Arsip'], true)
            ? $data['status_surat'] : $statusDefault;

        $uploadedFile = self::uploadFile($file, 'persuratan');

        $ttdMode = (($data['ttd_mode'] ?? 'kepsek') === 'manual') ? 'manual' : 'kepsek';
        $penandatanganNama = trim((string)($data['penandatangan'] ?? ''));
        $penandatanganJabatan = trim((string)($data['penandatangan_jabatan'] ?? ''));
        $penandatanganNiy = trim((string)($data['penandatangan_niy'] ?? ''));

        if ($arah === 'keluar' && $ttdMode === 'kepsek') {
            if ($scope === 'sekolah') {
                $ksInfo = self::getKepalaSekolahFromSettings($unitNama);
                if (!empty($ksInfo['nama'])) {
                    $penandatanganNama = $ksInfo['nama'];
                }
                $penandatanganJabatan = $ksInfo['jabatan'] ?: ('Kepala ' . $unitNama);
                $penandatanganNiy = $ksInfo['nip'] ?: '';
            } else {
                $kopUnit = self::getKopByUnit($scope, $unitNama);
                if ($penandatanganNama === '' && !empty($kopUnit['penandatangan_nama'])) {
                    $penandatanganNama = trim((string)$kopUnit['penandatangan_nama']);
                }
                if ($penandatanganJabatan === '' && !empty($kopUnit['penandatangan_jabatan'])) {
                    $penandatanganJabatan = trim((string)$kopUnit['penandatangan_jabatan']);
                }
                if ($penandatanganNiy === '' && !empty($kopUnit['penandatangan_niy'])) {
                    $penandatanganNiy = trim((string)$kopUnit['penandatangan_niy']);
                }
            }
        }

        $templateValuesJson = null;
        if (isset($data['template_values_json']) && trim((string)$data['template_values_json']) !== '') {
            $decodedVal = json_decode((string)$data['template_values_json'], true);
            if (is_array($decodedVal)) {
                $templateValuesJson = json_encode($decodedVal, JSON_UNESCAPED_UNICODE);
            }
        }

        $customLayoutJson = null;
        if (isset($data['custom_layout_json']) && trim((string)$data['custom_layout_json']) !== '') {
            $decodedLayout = json_decode((string)$data['custom_layout_json'], true);
            if (is_array($decodedLayout)) {
                $customLayoutJson = json_encode(self::normalizeLayoutConfig($decodedLayout), JSON_UNESCAPED_UNICODE);
            }
        } elseif ($templateId) {
            $tplRow = self::getTemplateById($templateId, $scope);
            if ($tplRow && !empty($tplRow['layout_json'])) {
                $customLayoutJson = $tplRow['layout_json'];
            }
        }

        if ($id && $id > 0) {
            $existing = self::getSuratById($id);
            $filePath = $uploadedFile ?: ($existing['file_lampiran'] ?? null);
            if ($templateId === null && array_key_exists('template_id', $data) && $data['template_id'] === '') {
                $finalTplId = null;
            } else {
                $finalTplId = $templateId ?? ($existing['template_id'] ?? null);
            }
            $finalTplValues = array_key_exists('template_values_json', $data)
                ? $templateValuesJson
                : ($existing['template_values_json'] ?? null);
            $finalCustomLayout = array_key_exists('custom_layout_json', $data)
                ? $customLayoutJson
                : ($existing['custom_layout_json'] ?? null);

            $finalNomorUrut = $nomorUrut ?? ($existing['nomor_urut'] ?? null);

            self::db()->query("
                UPDATE `persuratan_surat` SET
                    `arah` = ?, `unit_nama` = ?, `jenis_id` = ?, `template_id` = ?, `kode_surat` = ?,
                    `nomor_urut` = ?, `nomor_surat` = ?, `tanggal_surat` = ?, `tanggal_diterima` = ?,
                    `pengirim` = ?, `tujuan` = ?, `perihal` = ?, `sifat_surat` = ?,
                    `isi_ringkas` = ?, `template_values_json` = ?, `custom_layout_json` = ?,
                    `disposisi` = ?, `penandatangan` = ?, `ttd_mode` = ?, `penandatangan_jabatan` = ?, `penandatangan_niy` = ?,
                    `lampiran_ket` = ?, `file_lampiran` = ?, `status_surat` = ?
                WHERE `id` = ? AND `scope` = ?
            ", [
                $arah, $unitNama, $jenisId, $finalTplId, $kodeSurat ?: null,
                $finalNomorUrut, $nomorSurat, $tanggalSurat, $tanggalDiterima,
                trim((string)($data['pengirim'] ?? '')) ?: null,
                trim((string)($data['tujuan'] ?? '')) ?: null,
                trim((string)($data['perihal'] ?? '')),
                $sifat,
                trim((string)($data['isi_ringkas'] ?? '')) ?: null,
                $finalTplValues,
                $finalCustomLayout,
                trim((string)($data['disposisi'] ?? '')) ?: null,
                $penandatanganNama ?: null,
                $ttdMode,
                $penandatanganJabatan ?: null,
                $penandatanganNiy ?: null,
                trim((string)($data['lampiran_ket'] ?? '')) ?: null,
                $filePath,
                $status,
                $id, $scope
            ]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `persuratan_surat` (
                `scope`, `arah`, `unit_nama`, `jenis_id`, `template_id`, `kode_surat`, `nomor_urut`, `nomor_surat`,
                `tanggal_surat`, `tanggal_diterima`, `pengirim`, `tujuan`, `perihal`, `sifat_surat`,
                `isi_ringkas`, `template_values_json`, `custom_layout_json`, `disposisi`, `penandatangan`, `ttd_mode`, `penandatangan_jabatan`, `penandatangan_niy`, `lampiran_ket`, `file_lampiran`, `status_surat`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $scope, $arah, $unitNama, $jenisId, $templateId, $kodeSurat ?: null, $nomorUrut, $nomorSurat,
            $tanggalSurat, $tanggalDiterima,
            trim((string)($data['pengirim'] ?? '')) ?: null,
            trim((string)($data['tujuan'] ?? '')) ?: null,
            trim((string)($data['perihal'] ?? '')),
            $sifat,
            trim((string)($data['isi_ringkas'] ?? '')) ?: null,
            $templateValuesJson,
            $customLayoutJson,
            trim((string)($data['disposisi'] ?? '')) ?: null,
            $penandatanganNama ?: null,
            $ttdMode,
            $penandatanganJabatan ?: null,
            $penandatanganNiy ?: null,
            trim((string)($data['lampiran_ket'] ?? '')) ?: null,
            $uploadedFile,
            $status,
            class_exists('Auth') ? (int)(Auth::id() ?? 0) : null
        ]);

        return (int)self::db()->lastInsertId();
    }

    public static function deleteSurat(string $scope, int $id): bool
    {
        self::ensureSchema();
        $row = self::getSuratById($id);
        if ($row && !empty($row['file_lampiran'])) {
            $abs = BASE_PATH . '/public/' . ltrim($row['file_lampiran'], '/');
            if (is_file($abs)) @unlink($abs);
        }
        self::db()->query("DELETE FROM `persuratan_surat` WHERE id = ? AND scope = ?", [$id, $scope]);
        return true;
    }

    public static function getJenisList(string $scope, bool $onlyActive = false): array
    {
        self::ensureSchema();
        $sql = "SELECT * FROM `persuratan_jenis` WHERE scope = ?" . ($onlyActive ? " AND is_active = 1" : "") . " ORDER BY kode_surat ASC";
        return self::db()->findAll($sql, [$scope]);
    }

    public static function saveJenis(string $scope, array $data, ?int $id = null): int
    {
        self::ensureSchema();
        $kode = strtoupper(trim((string)($data['kode_surat'] ?? '')));
        $nama = trim((string)($data['nama_jenis'] ?? ''));
        $fmt  = trim((string)($data['format_nomor'] ?? '{no}/{kode}/{unit}/{romawi}/{tahun}')) ?: '{no}/{kode}/{unit}/{romawi}/{tahun}';
        $ket  = trim((string)($data['keterangan'] ?? '')) ?: null;
        $akt  = isset($data['is_active']) ? 1 : 0;

        if ($id && $id > 0) {
            self::db()->query("
                UPDATE `persuratan_jenis` SET kode_surat = ?, nama_jenis = ?, format_nomor = ?, keterangan = ?, is_active = ?
                WHERE id = ? AND scope = ?
            ", [$kode, $nama, $fmt, $ket, $akt, $id, $scope]);
            return $id;
        }
        self::db()->query("
            INSERT INTO `persuratan_jenis` (scope, kode_surat, nama_jenis, format_nomor, keterangan, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$scope, $kode, $nama, $fmt, $ket, $akt]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteJenis(string $scope, int $id): bool
    {
        self::ensureSchema();
        self::db()->query("DELETE FROM `persuratan_jenis` WHERE id = ? AND scope = ?", [$id, $scope]);
        return true;
    }

    public static function getKopList(string $scope): array
    {
        self::ensureSchema();
        $units = self::getUnitsForScope($scope);
        $placeholders = implode(',', array_fill(0, count($units), '?'));
        $rows = self::db()->findAll(
            "SELECT * FROM `persuratan_kop` WHERE scope = ? AND unit_nama IN ($placeholders) ORDER BY id ASC",
            array_merge([$scope], $units)
        );
        $map = [];
        foreach ($rows as $r) {
            $map[$r['unit_nama']] = $r;
        }
        return $map;
    }

    public static function getKopByUnit(string $scope, string $unitNama): array
    {
        self::ensureSchema();
        $row = self::db()->find(
            "SELECT * FROM `persuratan_kop` WHERE scope = ? AND unit_nama = ? LIMIT 1",
            [$scope, $unitNama]
        );
        if (!$row) {
            $row = [
                'scope' => $scope,
                'unit_nama' => $unitNama,
                'kode_unit' => strtoupper($unitNama) . '-BIP',
                'baris_1' => 'YAYASAN BINA INSAN PALU',
                'baris_2' => strtoupper($unitNama) . ' ISLAM TERPADU BINA INSAN PALU',
                'sub_judul' => '',
                'alamat' => 'Jl. Banteng No. 1, Kel. Tatura Selatan, Palu Selatan, Kota Palu',
                'kontak' => 'Telp: (0451) 481-999 | Email: info@binainsanpalu.sch.id',
                'logo_kiri' => null,
                'logo_kanan' => null,
                'kop_gambar' => null,
                'cap_gambar' => null,
                'penandatangan_nama' => '',
                'penandatangan_jabatan' => 'Pimpinan ' . $unitNama,
                'penandatangan_niy' => '',
            ];
        }

        if ($scope === 'sekolah') {
            $ks = self::getKepalaSekolahFromSettings($unitNama);
            $row['kepsek_nama'] = $ks['nama'] ?? '';
            $row['kepsek_nip'] = $ks['nip'] ?? '';
            $row['kepsek_jabatan'] = $ks['jabatan'] ?? ('Kepala ' . $unitNama);
            $row['logo_unit_setting'] = $ks['logo_unit'] ?? '';
            if (empty($row['logo_kiri']) && !empty($ks['logo_unit'])) {
                $row['logo_kiri_setting_url'] = function_exists('url') ? url(ltrim($ks['logo_unit'], '/')) : $ks['logo_unit'];
            }
            if (empty(trim((string)($row['penandatangan_nama'] ?? ''))) && !empty($row['kepsek_nama'])) {
                $row['penandatangan_nama'] = $row['kepsek_nama'];
            }
            if (empty(trim((string)($row['penandatangan_niy'] ?? ''))) && !empty($row['kepsek_nip'])) {
                $row['penandatangan_niy'] = $row['kepsek_nip'];
            }
        } else {
            $row['kepsek_nama'] = $row['penandatangan_nama'] ?? '';
            $row['kepsek_nip'] = $row['penandatangan_niy'] ?? '';
            $row['kepsek_jabatan'] = $row['penandatangan_jabatan'] ?? 'Ketua Yayasan';
        }

        return $row;
    }

    public static function saveKop(string $scope, array $data, array $files = []): bool
    {
        self::ensureSchema();
        $unitNama = trim((string)($data['unit_nama'] ?? ($scope === 'yayasan' ? 'Yayasan' : 'SD')));
        $existing = self::db()->find("SELECT * FROM `persuratan_kop` WHERE scope = ? AND unit_nama = ? LIMIT 1", [$scope, $unitNama]);

        $logoKiri = self::uploadFile($files['logo_kiri'] ?? null, 'persuratan_kop') ?: ($existing['logo_kiri'] ?? null);
        $logoKanan = self::uploadFile($files['logo_kanan'] ?? null, 'persuratan_kop') ?: ($existing['logo_kanan'] ?? null);
        $kopGambar = !empty($data['hapus_kop_gambar']) ? null : (self::uploadFile($files['kop_gambar'] ?? null, 'persuratan_kop') ?: ($existing['kop_gambar'] ?? null));
        $capGambar = !empty($data['hapus_cap_gambar']) ? null : (self::uploadFile($files['cap_gambar'] ?? null, 'persuratan_kop') ?: ($existing['cap_gambar'] ?? null));

        $params = [
            strtoupper(trim((string)($data['kode_unit'] ?? $unitNama))),
            trim((string)($data['baris_1'] ?? 'YAYASAN BINA INSAN PALU')),
            trim((string)($data['baris_2'] ?? '')),
            trim((string)($data['sub_judul'] ?? '')) ?: null,
            trim((string)($data['alamat'] ?? '')) ?: null,
            trim((string)($data['kontak'] ?? '')) ?: null,
            $logoKiri,
            $logoKanan,
            $kopGambar,
            $capGambar,
            trim((string)($data['penandatangan_nama'] ?? '')) ?: null,
            trim((string)($data['penandatangan_jabatan'] ?? '')) ?: null,
            trim((string)($data['penandatangan_niy'] ?? '')) ?: null,
        ];

        if ($existing) {
            self::db()->query("
                UPDATE `persuratan_kop` SET
                    kode_unit = ?, baris_1 = ?, baris_2 = ?, sub_judul = ?,
                    alamat = ?, kontak = ?, logo_kiri = ?, logo_kanan = ?,
                    kop_gambar = ?, cap_gambar = ?,
                    penandatangan_nama = ?, penandatangan_jabatan = ?, penandatangan_niy = ?
                WHERE id = ?
            ", array_merge($params, [(int)$existing['id']]));
        } else {
            self::db()->query("
                INSERT INTO `persuratan_kop`
                (scope, unit_nama, kode_unit, baris_1, baris_2, sub_judul, alamat, kontak, logo_kiri, logo_kanan, kop_gambar, cap_gambar, penandatangan_nama, penandatangan_jabatan, penandatangan_niy)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", array_merge([$scope, $unitNama], $params));
        }
        return true;
    }

    /**
     * Cari Kepala Sekolah berdasarkan penugasan pada unit terkait
     */
    public static function findKepalaSekolahByUnit(string $unitNama): ?array
    {
        self::ensureSchema();
        $unitTrim = trim($unitNama);
        if ($unitTrim === '') {
            return null;
        }
        $unitLike = '%' . strtolower($unitTrim) . '%';

        $row = self::db()->find("
            SELECT
                p.id, p.nama, p.gelar, p.niy, p.no_wa,
                COALESCE(NULLIF(TRIM(mj.nama), ''), NULLIF(TRIM(p.jabatan), ''), 'Kepala Sekolah') as jabatan_nama,
                COALESCE(NULLIF(TRIM(mu.nama), ''), NULLIF(TRIM(p.unit_tugas), ''), ?) as unit_nama
            FROM `pegawai` p
            LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id
            LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            WHERE p.is_active = 1
              AND (
                  LOWER(COALESCE(mj.nama, '')) LIKE '%kepala sekolah%'
                  OR LOWER(COALESCE(mj.nama, '')) LIKE '%kepala paud%'
                  OR LOWER(COALESCE(mj.nama, '')) LIKE '%kepsek%'
                  OR LOWER(COALESCE(p.jabatan, '')) LIKE '%kepala sekolah%'
                  OR LOWER(COALESCE(p.jabatan, '')) LIKE '%kepala paud%'
                  OR LOWER(COALESCE(p.jabatan, '')) LIKE '%kepsek%'
              )
              AND (
                  LOWER(COALESCE(mu.nama, '')) LIKE ?
                  OR LOWER(COALESCE(p.unit_tugas, '')) LIKE ?
              )
            ORDER BY
                CASE WHEN pp.id IS NOT NULL AND mj.id IS NOT NULL THEN 0 ELSE 1 END ASC,
                pp.id DESC,
                p.id DESC
            LIMIT 1
        ", [$unitTrim, $unitLike, $unitLike]);

        return $row ?: null;
    }

    public static function getSuratByToken(string $token): ?array
    {
        self::ensureSchema();
        $token = trim($token);
        if ($token === '') return null;
        $row = self::db()->find("
            SELECT s.*, j.nama_jenis, j.kode_surat as jenis_kode
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE s.approval_token = ?
            LIMIT 1
        ", [$token]);
        return $row ?: null;
    }

    /**
     * Ambil data Kepala Sekolah unit dari Pengaturan Sistem (`settings`) + fallback penugasan pegawai
     */
    public static function getKepalaSekolahFromSettings(string $unitNama): array
    {
        $u = strtoupper(trim($unitNama));
        $nama = '';
        $nip = '';
        $namaSekolah = '';
        $logoUnit = '';

        try {
            $rows = self::db()->findAll(
                "SELECT setting_key, setting_value FROM `settings` WHERE setting_key IN (?, ?, ?, ?)",
                ["kepala_sekolah_{$u}", "nip_kepala_sekolah_{$u}", "nama_sekolah_{$u}", "logo_unit_{$u}"]
            );
            $kv = [];
            foreach ($rows as $r) {
                $kv[$r['setting_key']] = trim((string)($r['setting_value'] ?? ''));
            }
            $nama = $kv["kepala_sekolah_{$u}"] ?? '';
            $nip = $kv["nip_kepala_sekolah_{$u}"] ?? '';
            $namaSekolah = $kv["nama_sekolah_{$u}"] ?? '';
            $logoUnit = $kv["logo_unit_{$u}"] ?? '';
        } catch (Throwable $e) {}

        $pegawaiRow = self::findKepalaSekolahByUnit($unitNama);
        if ($nama === '' && $pegawaiRow) {
            $gelar = trim((string)($pegawaiRow['gelar'] ?? ''));
            $nama = trim((string)($pegawaiRow['nama'] ?? ''))
                  . ($gelar !== '' && stripos((string)($pegawaiRow['nama'] ?? ''), $gelar) === false ? ', ' . $gelar : '');
        }
        if ($nip === '' && $pegawaiRow && !empty($pegawaiRow['niy'])) {
            $nip = trim((string)$pegawaiRow['niy']);
        }

        // Cocokkan pegawai berdasarkan nama Kepala Sekolah dari settings bila perlu No. WA
        $matchedPegawai = null;
        if ($nama !== '') {
            $baseName = trim(explode(',', $nama)[0]);
            if ($baseName !== '') {
                $matchedPegawai = self::db()->find(
                    "SELECT id, nama, gelar, niy, no_wa, email FROM `pegawai` WHERE is_active = 1 AND LOWER(nama) LIKE ? ORDER BY id DESC LIMIT 1",
                    ['%' . strtolower($baseName) . '%']
                );
            }
        }
        if (!$matchedPegawai) {
            $matchedPegawai = $pegawaiRow;
        }

        $jabatan = ($u === 'PAUD')
            ? 'Kepala PAUD IT Bina Insan Palu'
            : ("Kepala {$u} IT Bina Insan Palu");
        if (!empty($pegawaiRow['jabatan_nama'])) {
            $jabatan = $pegawaiRow['jabatan_nama'];
        }

        return [
            'nama'         => $nama,
            'nip'          => $nip,
            'jabatan'      => $jabatan,
            'nama_sekolah' => $namaSekolah,
            'logo_unit'    => $logoUnit,
            'pegawai_id'   => $matchedPegawai ? (int)$matchedPegawai['id'] : null,
            'no_wa'        => $matchedPegawai ? trim((string)($matchedPegawai['no_wa'] ?? '')) : '',
        ];
    }

    /**
     * Cari seluruh user aktif dengan peran akun Kepala Sekolah yang sesuai unit/jenjang surat
     */
    public static function findKepalaSekolahUsersByUnit(string $unitNama): array
    {
        $unitUpper = strtoupper(trim($unitNama));
        $unitLower = strtolower($unitUpper);
        $userIds = [];
        $pegawaiIds = [];

        try {
            $rows = self::db()->findAll("
                SELECT DISTINCT
                    u.id AS user_id,
                    u.pegawai_id,
                    u.full_name,
                    u.email,
                    u.allowed_jenjang AS user_jenjang,
                    r.slug AS role_slug,
                    r.name AS role_name,
                    r.allowed_jenjang AS role_jenjang,
                    p.unit_tugas AS pegawai_unit
                FROM `users` u
                JOIN `user_roles` ur ON ur.user_id = u.id
                JOIN `roles` r ON r.id = ur.role_id
                LEFT JOIN `pegawai` p ON p.id = u.pegawai_id
                WHERE u.is_active = 1
                  AND (
                      LOWER(r.slug) LIKE '%kepala%'
                      OR LOWER(r.slug) LIKE '%kepsek%'
                      OR LOWER(r.name) LIKE '%kepala sekolah%'
                      OR LOWER(r.name) LIKE '%kepala paud%'
                      OR LOWER(r.name) LIKE '%kepsek%'
                  )
                  AND LOWER(r.slug) NOT LIKE '%wakil%'
                  AND LOWER(r.name) NOT LIKE '%wakil%'
                  AND LOWER(r.slug) NOT LIKE '%yayasan%'
            ");

            $allJenjang = ['PAUD', 'SD', 'SMP', 'SMA'];
            $unrestrictedUserIds = [];
            $unrestrictedPegawaiIds = [];

            foreach ($rows as $row) {
                $combinedScope = strtoupper(trim(
                    ($row['user_jenjang'] ?? '') . ' ' .
                    ($row['role_jenjang'] ?? '') . ' ' .
                    ($row['pegawai_unit'] ?? '')
                ));
                $roleLabel = strtolower(($row['role_slug'] ?? '') . ' ' . ($row['role_name'] ?? ''));

                $mentionedUnits = [];
                foreach ($allJenjang as $jj) {
                    if (preg_match('/\b' . $jj . '\b/i', $combinedScope) || preg_match('/(?:^|[\s_-])' . strtolower($jj) . '(?:$|[\s_-])/i', $roleLabel)) {
                        $mentionedUnits[] = $jj;
                    }
                }

                if ($unitUpper === '' || in_array($unitUpper, $mentionedUnits, true)) {
                    $userIds[] = (int)$row['user_id'];
                    if (!empty($row['pegawai_id'])) {
                        $pegawaiIds[] = (int)$row['pegawai_id'];
                    }
                } elseif (empty($mentionedUnits)) {
                    $unrestrictedUserIds[] = (int)$row['user_id'];
                    if (!empty($row['pegawai_id'])) {
                        $unrestrictedPegawaiIds[] = (int)$row['pegawai_id'];
                    }
                }
            }

            if (empty($userIds) && !empty($unrestrictedUserIds)) {
                $userIds = $unrestrictedUserIds;
                $pegawaiIds = array_merge($pegawaiIds, $unrestrictedPegawaiIds);
            }
        } catch (Throwable $e) {}

        // Sertakan juga akun user yang terhubung langsung dengan Kepala Sekolah dari Pengaturan Sistem
        $ks = self::getKepalaSekolahFromSettings($unitNama);
        if (!empty($ks['pegawai_id'])) {
            $pegawaiIds[] = (int)$ks['pegawai_id'];
            $uRow = self::db()->find("SELECT id FROM `users` WHERE is_active = 1 AND pegawai_id = ? LIMIT 1", [(int)$ks['pegawai_id']]);
            if ($uRow) {
                $userIds[] = (int)$uRow['id'];
            }
        }
        if (!empty($ks['nama'])) {
            $baseName = trim(explode(',', $ks['nama'])[0]);
            if ($baseName !== '') {
                $uByName = self::db()->findAll("SELECT id, pegawai_id FROM `users` WHERE is_active = 1 AND LOWER(full_name) LIKE ?", ['%' . strtolower($baseName) . '%']);
                foreach ($uByName as $ub) {
                    $userIds[] = (int)$ub['id'];
                    if (!empty($ub['pegawai_id'])) {
                        $pegawaiIds[] = (int)$ub['pegawai_id'];
                    }
                }
            }
        }

        return [
            'user_ids'    => array_values(array_unique(array_filter($userIds))),
            'pegawai_ids' => array_values(array_unique(array_filter($pegawaiIds))),
        ];
    }

    public static function initiateSchoolApprovalAndNotifyWa(int $suratId): array
    {
        self::ensureSchema();
        $surat = self::getSuratById($suratId);
        if (!$surat) {
            return ['sent' => false, 'message' => 'Surat tidak ditemukan'];
        }
        if (($surat['scope'] ?? '') !== 'sekolah' || ($surat['arah'] ?? '') !== 'keluar') {
            return ['sent' => false, 'message' => 'Approval hanya berlaku untuk surat keluar sekolah'];
        }

        $token = trim((string)($surat['approval_token'] ?? ''));
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
        }

        $ks = self::getKepalaSekolahFromSettings((string)$surat['unit_nama']);
        $approverId = $ks['pegawai_id'] ?? null;
        $approverNama = !empty($ks['nama']) ? $ks['nama'] : ($surat['penandatangan'] ?: null);
        $approverJabatan = !empty($ks['jabatan']) ? $ks['jabatan'] : ('Kepala ' . $surat['unit_nama']);
        $approverNiy = !empty($ks['nip']) ? $ks['nip'] : ($surat['penandatangan_niy'] ?? null);

        // Pastikan status approval & token tersimpan dulu agar notifikasi portal langsung bisa dibuka
        $newStatus = ($surat['approval_status'] === 'approved') ? 'approved' : 'pending';
        self::db()->query("
            UPDATE `persuratan_surat` SET
                approval_status = ?,
                approval_token = ?,
                approver_pegawai_id = ?,
                approver_nama = ?,
                approver_jabatan = ?,
                approver_niy = ?
            WHERE id = ?
        ", [
            $newStatus,
            $token,
            $approverId,
            $approverNama,
            $approverJabatan,
            $approverNiy,
            $suratId
        ]);

        // 1. Kirim Notifikasi Portal (Web + Mobile + Inbox) ke Akun Peran Kepala Sekolah & Admin
        $portalNotified = 0;
        try {
            $targets = self::findKepalaSekolahUsersByUnit((string)$surat['unit_nama']);
            require_once BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            $tglFmt = date('d/m/Y', strtotime($surat['tanggal_surat']));
            $notifRes = PusatNotifikasiModel::sendPersonalNotification(
                $targets['user_ids'] ?? [],
                $targets['pegawai_ids'] ?? [],
                [
                    'judul'           => 'Permohonan Approve Surat Keluar (' . $surat['unit_nama'] . ')',
                    'pesan'           => "No: {$surat['nomor_surat']} ({$tglFmt}) — {$surat['perihal']}. Klik untuk meninjau & membubuhkan TTD.",
                    'link_url'        => '/persuratan/approve/' . $token,
                    'link_label'      => 'Lihat & Approve Surat',
                    'prioritas'       => 'urgent',
                    'topic'           => 'persuratan_approve',
                    'unit'            => (string)$surat['unit_nama'],
                    'notify_admins'   => true,
                    'created_by'      => class_exists('Auth') ? Auth::id() : null,
                    'created_by_name' => class_exists('Auth') ? (Auth::name() ?: 'Admin Persuratan') : 'Admin Persuratan',
                ]
            );
            $portalNotified = (int)($notifRes['sent_users'] ?? 0);
        } catch (Throwable $e) {
            error_log('Persuratan portal notif error: ' . $e->getMessage());
        }

        // 2. Tetap Kirim WA Approve ke Kepala Sekolah
        $waStatus = 'Menunggu pengiriman WA';
        $sent = false;
        $waTime = null;

        if (!$approverNama) {
            $waStatus = 'Kepala Sekolah unit ' . $surat['unit_nama'] . ' belum diatur di Pengaturan Sistem / Penugasan';
        } elseif (empty(trim((string)($ks['no_wa'] ?? '')))) {
            $waStatus = 'No. WA Kepala Sekolah (' . $approverNama . ') belum diisi di Data Pegawai';
        } else {
            require_once BASE_PATH . '/core/WaGateway.php';
            $approveUrl = self::buildPublicUrl('persuratan/approve/' . $token);
            $tglFmt = date('d/m/Y', strtotime($surat['tanggal_surat']));
            $msg = "*PERMOHONAN APPROVE & TTD SURAT*\n"
                 . "Yth. *{$approverNama}*\n"
                 . "({$approverJabatan})\n\n"
                 . "Ada surat keluar unit *{$surat['unit_nama']}* yang dibuat oleh admin dan memerlukan persetujuan serta tanda tangan Anda:\n"
                 . "• Nomor: *{$surat['nomor_surat']}*\n"
                 . "• Tanggal: {$tglFmt}\n"
                 . "• Tujuan: " . ($surat['tujuan'] ?: '-') . "\n"
                 . "• Perihal: *{$surat['perihal']}*\n\n"
                 . "Silakan buka link berikut untuk melihat tampilan surat, tanda tangan langsung, dan membubuhkan cap unit:\n"
                 . $approveUrl . "\n\n"
                 . "_Link otomatis tidak dapat diakses lagi setelah surat di-approve._";

            $waRes = WaGateway::send((string)$ks['no_wa'], $msg, ['module' => 'persuratan']);
            $sent = !empty($waRes['success']);
            $waTime = $sent ? date('Y-m-d H:i:s') : null;
            $waStatus = $sent
                ? ('Terkirim ke ' . $approverNama . ' (' . ($waRes['target'] ?? $ks['no_wa']) . ')')
                : ('Gagal kirim WA: ' . ($waRes['message'] ?? 'Gateway error'));
        }

        if ($portalNotified > 0) {
            $waStatus = "Notif Portal ({$portalNotified} akun Kepsek) & " . $waStatus;
        }

        self::db()->query("
            UPDATE `persuratan_surat` SET
                wa_notified_at = COALESCE(?, wa_notified_at),
                wa_notify_status = ?
            WHERE id = ?
        ", [
            $waTime,
            substr($waStatus, 0, 145),
            $suratId
        ]);

        return [
            'sent'            => $sent || ($portalNotified > 0),
            'wa_sent'         => $sent,
            'portal_notified' => $portalNotified,
            'message'         => $waStatus,
            'approver_nama'   => $approverNama,
            'token'           => $token,
        ];
    }

    public static function saveApprovalSignature(string $token, string $action, string $ttdBase64 = '', string $note = ''): array
    {
        self::ensureSchema();
        $surat = self::getSuratByToken($token);
        if (!$surat) {
            throw new Exception('Link persetujuan surat tidak valid.');
        }
        if (($surat['approval_status'] ?? '') === 'approved') {
            throw new Exception('Surat ini sudah di-approve sebelumnya.');
        }

        $id = (int)$surat['id'];
        $notifyCreator = static function (string $statusCode, string $noteText) use ($surat): void {
            $creatorId = (int)($surat['created_by'] ?? 0);
            if ($creatorId <= 0) return;
            try {
                require_once BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
                $isOk = ($statusCode === 'approved');
                $baseMod = (($surat['scope'] ?? 'sekolah') === 'yayasan') ? 'persuratan-yayasan' : 'persuratan-sekolah';
                PusatNotifikasiModel::sendPersonalNotification([$creatorId], [], [
                    'judul'           => $isOk ? 'Surat Keluar Di-Approve & TTD Kepsek' : 'Surat Keluar Ditolak Kepsek',
                    'pesan'           => "No: {$surat['nomor_surat']} — {$surat['perihal']}" . ($noteText !== '' ? " ({$noteText})" : ''),
                    'link_url'        => $baseMod . '?tab=keluar',
                    'link_label'      => 'Buka Surat Keluar',
                    'prioritas'       => $isOk ? 'success' : 'urgent',
                    'topic'           => 'persuratan_result',
                    'created_by_name' => $surat['approver_nama'] ?: 'Kepala Sekolah',
                ]);
            } catch (Throwable $e) {}
        };

        if ($action === 'reject') {
            $rejectNote = trim($note) ?: 'Ditolak oleh Kepala Sekolah';
            self::db()->query("
                UPDATE `persuratan_surat` SET
                    approval_status = 'rejected',
                    approval_note = ?,
                    approved_at = NOW()
                WHERE id = ?
            ", [$rejectNote, $id]);
            $notifyCreator('rejected', $rejectNote);
            return ['status' => 'rejected'];
        }

        // Validasi & simpan gambar TTD canvas PNG
        if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,(.+)$/', $ttdBase64, $m)) {
            throw new Exception('Tanda tangan digital wajib diisi terlebih dahulu.');
        }
        $rawImg = base64_decode($m[2], true);
        if ($rawImg === false || strlen($rawImg) < 100) {
            throw new Exception('Data gambar tanda tangan tidak valid.');
        }

        $dirRel = 'uploads/persuratan_ttd';
        $dirAbs = BASE_PATH . '/public/' . $dirRel;
        if (!is_dir($dirAbs)) {
            @mkdir($dirAbs, 0755, true);
        }
        $ext = ($m[1] === 'jpeg' || $m[1] === 'jpg') ? 'jpg' : 'png';
        $fileName = 'ttd_' . $id . '_' . date('YmdHis') . '.' . $ext;
        if (file_put_contents($dirAbs . '/' . $fileName, $rawImg) === false) {
            throw new Exception('Gagal menyimpan file tanda tangan.');
        }
        $ttdRel = $dirRel . '/' . $fileName;

        $penandatanganFinal = trim((string)($surat['approver_nama'] ?? '')) ?: trim((string)($surat['penandatangan'] ?? ''));

        self::db()->query("
            UPDATE `persuratan_surat` SET
                approval_status = 'approved',
                ttd_gambar = ?,
                approved_at = NOW(),
                approval_note = ?,
                status_surat = 'Terkirim',
                penandatangan = COALESCE(NULLIF(?, ''), penandatangan)
            WHERE id = ?
        ", [$ttdRel, trim($note) ?: null, $penandatanganFinal, $id]);

        $notifyCreator('approved', trim($note));

        return ['status' => 'approved', 'ttd_gambar' => $ttdRel];
    }

    public static function getPendingApprovals(string $scope): array
    {
        self::ensureSchema();
        if ($scope !== 'sekolah') {
            return [];
        }
        $units = self::getUnitsForScope($scope);
        if (empty($units)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($units), '?'));
        $params = array_merge([$scope], $units);
        return self::db()->findAll("
            SELECT s.*, j.nama_jenis
            FROM `persuratan_surat` s
            LEFT JOIN `persuratan_jenis` j ON j.id = s.jenis_id
            WHERE s.scope = ? AND s.arah = 'keluar'
              AND s.unit_nama IN ($placeholders)
              AND s.approval_status = 'pending'
              AND COALESCE(s.approval_token, '') <> ''
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT 50
        ", $params);
    }

    public static function isKepalaSekolahUser(): bool
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return false;
        }
        $roles = Auth::roles();
        if (is_array($roles)) {
            foreach ($roles as $r) {
                $slug = strtolower((string)(is_array($r) ? ($r['slug'] ?? $r['name'] ?? '') : $r));
                if ((str_contains($slug, 'kepala') || str_contains($slug, 'kepsek')) && !str_contains($slug, 'wakil')) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function buildPublicUrl(string $path): string
    {
        $clean = ltrim($path, '/');
        if (defined('BASE_URL') && BASE_URL) {
            return rtrim(BASE_URL, '/') . '/' . $clean;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/' . $clean;
    }

    // ═══════════════════════════════════════════════════════════
    // TEMPLATE SURAT KELUAR & CUSTOM LAYOUT (LOGO, KOP, TTD)
    // ═══════════════════════════════════════════════════════════

    public static function defaultLayoutConfig(): array
    {
        return [
            'paper_size'       => 'F4',
            'font_family'      => 'times',
            'font_size'        => 12,
            'line_height'      => 1.5,
            'margin_top'       => 16,
            'margin_bottom'    => 16,
            'margin_left'      => 20,
            'margin_right'     => 20,
            'kop_source'        => 'unit',
            'prefer_kop_gambar' => true,
            'logo_position'     => 'kiri_kanan',
            'logo_size'        => 70,
            'kop_align'        => 'center',
            'kop_border'       => 'double',
            'header_mode'      => 'resmi_kanan',
            'judul_surat'      => '',
            'judul_underline'  => true,
            'kota_surat'       => 'Palu',
            'show_kepada'      => true,
            'ttd_position'     => 'kanan',
            'ttd_offset_x'     => 0,
            'ttd_margin_top'   => 24,
            'ttd_space_height' => 76,
            'ttd_align'        => 'left',
            'ttd_show_date'    => false,
            'ttd_prefix_text'  => '',
            'cap_position'     => 'kiri',
            'ttd2_prefix'      => 'Mengetahui,',
            'ttd2_jabatan'     => '',
            'ttd2_nama'        => '',
            'ttd2_niy'         => '',
        ];
    }

    public static function normalizeLayoutConfig(array $input): array
    {
        $def = self::defaultLayoutConfig();
        $m = array_merge($def, $input);

        return [
            'paper_size'       => in_array($m['paper_size'], ['F4', 'A4'], true) ? $m['paper_size'] : 'F4',
            'font_family'      => in_array($m['font_family'], ['times', 'sans', 'georgia'], true) ? $m['font_family'] : 'times',
            'font_size'        => max(9, min(14, (int)$m['font_size'])),
            'line_height'      => max(1.1, min(2.0, round((float)$m['line_height'], 2))),
            'margin_top'       => max(8, min(35, (int)$m['margin_top'])),
            'margin_bottom'    => max(8, min(35, (int)$m['margin_bottom'])),
            'margin_left'      => max(10, min(35, (int)$m['margin_left'])),
            'margin_right'     => max(10, min(35, (int)$m['margin_right'])),
            'kop_source'        => in_array($m['kop_source'], ['unit', 'none'], true) ? $m['kop_source'] : 'unit',
            'prefer_kop_gambar' => array_key_exists('prefer_kop_gambar', $input) ? !empty($input['prefer_kop_gambar']) : true,
            'logo_position'     => in_array($m['logo_position'], ['kiri_kanan', 'kiri', 'kanan', 'atas_tengah', 'banner', 'none'], true) ? $m['logo_position'] : 'kiri_kanan',
            'logo_size'        => max(40, min(120, (int)$m['logo_size'])),
            'kop_align'        => in_array($m['kop_align'], ['center', 'left', 'right'], true) ? $m['kop_align'] : 'center',
            'kop_border'       => in_array($m['kop_border'], ['double', 'solid', 'none'], true) ? $m['kop_border'] : 'double',
            'header_mode'      => in_array($m['header_mode'], ['resmi_kanan', 'judul_tengah', 'nomor_atas'], true) ? $m['header_mode'] : 'resmi_kanan',
            'judul_surat'      => substr(trim((string)$m['judul_surat']), 0, 120),
            'judul_underline'  => !empty($m['judul_underline']),
            'kota_surat'       => substr(trim((string)$m['kota_surat']) ?: 'Palu', 0, 60),
            'show_kepada'      => !empty($m['show_kepada']),
            'ttd_position'     => in_array($m['ttd_position'], ['kanan', 'kiri', 'tengah', 'dua_kolom'], true) ? $m['ttd_position'] : 'kanan',
            'ttd_offset_x'     => max(-140, min(140, (int)$m['ttd_offset_x'])),
            'ttd_margin_top'   => max(8, min(80, (int)$m['ttd_margin_top'])),
            'ttd_space_height' => max(40, min(130, (int)$m['ttd_space_height'])),
            'ttd_align'        => in_array($m['ttd_align'], ['left', 'center', 'right'], true) ? $m['ttd_align'] : 'left',
            'ttd_show_date'    => !empty($m['ttd_show_date']),
            'ttd_prefix_text'  => substr(trim((string)$m['ttd_prefix_text']), 0, 120),
            'cap_position'     => in_array($m['cap_position'], ['kiri', 'tengah', 'kanan', 'none'], true) ? $m['cap_position'] : 'kiri',
            'ttd2_prefix'      => substr(trim((string)$m['ttd2_prefix']), 0, 120),
            'ttd2_jabatan'     => substr(trim((string)$m['ttd2_jabatan']), 0, 120),
            'ttd2_nama'        => substr(trim((string)$m['ttd2_nama']), 0, 120),
            'ttd2_niy'         => substr(trim((string)$m['ttd2_niy']), 0, 60),
        ];
    }

    public static function getSuratLayout(array $surat): array
    {
        self::ensureSchema();
        $raw = [];
        if (!empty($surat['custom_layout_json'])) {
            $decoded = json_decode((string)$surat['custom_layout_json'], true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        } elseif (!empty($surat['template_id'])) {
            $tpl = self::getTemplateById((int)$surat['template_id']);
            if ($tpl && !empty($tpl['layout_json'])) {
                $decoded = json_decode((string)$tpl['layout_json'], true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                }
            }
        }
        return self::normalizeLayoutConfig($raw);
    }

    public static function getTemplateList(string $scope, bool $onlyActive = false): array
    {
        self::ensureSchema();
        $sql = "
            SELECT t.*, j.kode_surat, j.nama_jenis
            FROM `persuratan_template` t
            LEFT JOIN `persuratan_jenis` j ON j.id = t.jenis_id
            WHERE t.scope = ?
        " . ($onlyActive ? " AND t.is_active = 1" : "") . " ORDER BY t.is_active DESC, t.id DESC";
        $rows = self::db()->findAll($sql, [$scope]);
        foreach ($rows as &$r) {
            $r['fields'] = !empty($r['fields_json']) ? (json_decode((string)$r['fields_json'], true) ?: []) : [];
            $decodedLayout = !empty($r['layout_json']) ? (json_decode((string)$r['layout_json'], true) ?: []) : [];
            $r['layout'] = self::normalizeLayoutConfig($decodedLayout);
        }
        return $rows;
    }

    public static function getTemplateById(int $id, ?string $scope = null): ?array
    {
        self::ensureSchema();
        $sql = "SELECT t.*, j.kode_surat, j.nama_jenis FROM `persuratan_template` t LEFT JOIN `persuratan_jenis` j ON j.id = t.jenis_id WHERE t.id = ?";
        $params = [$id];
        if ($scope !== null) {
            $sql .= " AND t.scope = ?";
            $params[] = $scope;
        }
        $sql .= " LIMIT 1";
        $row = self::db()->find($sql, $params);
        if (!$row) {
            return null;
        }
        $row['fields'] = !empty($row['fields_json']) ? (json_decode((string)$row['fields_json'], true) ?: []) : [];
        $decodedLayout = !empty($row['layout_json']) ? (json_decode((string)$row['layout_json'], true) ?: []) : [];
        $row['layout'] = self::normalizeLayoutConfig($decodedLayout);
        return $row;
    }

    public static function saveTemplate(string $scope, array $data, ?int $id = null): int
    {
        self::ensureSchema();
        $nama = trim((string)($data['nama_template'] ?? ''));
        if ($nama === '') {
            throw new Exception('Nama template surat wajib diisi.');
        }
        $isi = trim((string)($data['isi_template'] ?? ''));
        if ($isi === '') {
            throw new Exception('Isi redaksi template surat tidak boleh kosong.');
        }

        $unitNama = trim((string)($data['unit_nama'] ?? '')) ?: null;
        $jenisId = !empty($data['jenis_id']) ? (int)$data['jenis_id'] : null;
        $targetSource = in_array($data['target_source'] ?? 'none', ['none', 'siswa', 'pegawai'], true)
            ? $data['target_source']
            : 'none';
        $deskripsi = trim((string)($data['deskripsi'] ?? '')) ?: null;
        $defPerihal = trim((string)($data['default_perihal'] ?? '')) ?: null;
        $defLampiran = trim((string)($data['default_lampiran'] ?? '')) ?: null;
        $isActive = !empty($data['is_active']) ? 1 : 0;

        $fieldsRaw = json_decode((string)($data['fields_json'] ?? '[]'), true);
        $cleanFields = [];
        $seenKeys = [];
        if (is_array($fieldsRaw)) {
            foreach ($fieldsRaw as $f) {
                if (!is_array($f)) continue;
                $rawKey = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', trim((string)($f['key'] ?? ''))));
                $rawKey = trim($rawKey, '_');
                if ($rawKey === '' || isset($seenKeys[$rawKey])) continue;
                $seenKeys[$rawKey] = true;
                $type = in_array($f['type'] ?? '', ['text', 'textarea', 'date', 'select'], true) ? $f['type'] : 'text';
                $cleanFields[] = [
                    'key'           => $rawKey,
                    'label'         => trim((string)($f['label'] ?? '')) ?: ucwords(str_replace('_', ' ', $rawKey)),
                    'type'          => $type,
                    'placeholder'   => trim((string)($f['placeholder'] ?? '')),
                    'default_value' => trim((string)($f['default_value'] ?? '')),
                    'options'       => trim((string)($f['options'] ?? '')),
                    'required'      => !empty($f['required']),
                ];
            }
        }
        $fieldsJson = json_encode($cleanFields, JSON_UNESCAPED_UNICODE);

        $layoutRaw = json_decode((string)($data['layout_json'] ?? '{}'), true);
        $layoutClean = self::normalizeLayoutConfig(is_array($layoutRaw) ? $layoutRaw : []);
        $layoutJson = json_encode($layoutClean, JSON_UNESCAPED_UNICODE);

        if ($id && $id > 0) {
            self::db()->query("
                UPDATE `persuratan_template` SET
                    `unit_nama` = ?, `jenis_id` = ?, `target_source` = ?, `nama_template` = ?, `deskripsi` = ?,
                    `default_perihal` = ?, `default_lampiran` = ?, `isi_template` = ?,
                    `fields_json` = ?, `layout_json` = ?, `is_active` = ?
                WHERE `id` = ? AND `scope` = ?
            ", [
                $unitNama, $jenisId, $targetSource, $nama, $deskripsi,
                $defPerihal, $defLampiran, $isi,
                $fieldsJson, $layoutJson, $isActive,
                $id, $scope
            ]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `persuratan_template` (
                `scope`, `unit_nama`, `jenis_id`, `target_source`, `nama_template`, `deskripsi`,
                `default_perihal`, `default_lampiran`, `isi_template`, `fields_json`,
                `layout_json`, `is_active`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $scope, $unitNama, $jenisId, $targetSource, $nama, $deskripsi,
            $defPerihal, $defLampiran, $isi, $fieldsJson,
            $layoutJson, $isActive, class_exists('Auth') ? (int)(Auth::id() ?? 0) : null
        ]);
        return (int)self::db()->lastInsertId();
    }

    public static function duplicateTemplate(string $scope, int $id): int
    {
        $tpl = self::getTemplateById($id, $scope);
        if (!$tpl) {
            throw new Exception('Template tidak ditemukan.');
        }
        return self::saveTemplate($scope, [
            'unit_nama'        => $tpl['unit_nama'],
            'jenis_id'         => $tpl['jenis_id'],
            'target_source'    => $tpl['target_source'] ?? 'none',
            'nama_template'    => $tpl['nama_template'] . ' (Salinan)',
            'deskripsi'        => $tpl['deskripsi'],
            'default_perihal'  => $tpl['default_perihal'],
            'default_lampiran' => $tpl['default_lampiran'],
            'isi_template'     => $tpl['isi_template'],
            'fields_json'      => $tpl['fields_json'] ?: '[]',
            'layout_json'      => $tpl['layout_json'] ?: '{}',
            'is_active'        => 1,
        ]);
    }

    public static function deleteTemplate(string $scope, int $id): bool
    {
        self::ensureSchema();
        self::db()->query("DELETE FROM `persuratan_template` WHERE id = ? AND scope = ?", [$id, $scope]);
        return true;
    }

    /**
     * Render teks isi surat secara aman ke HTML:
     * - Mendukung tabel biodata / rincian rata titik dua dengan sintaks `Label :: Nilai`
     * - Mendukung format tebal `**teks**` dan garis bawah `__teks__`
     */
    public static function renderBodyHtml(string $text): string
    {
        $lines = preg_split("/\r\n|\r|\n/", $text);
        if ($lines === false) {
            return nl2br(htmlspecialchars($text));
        }

        $formatInline = static function (string $s): string {
            $esc = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
            $esc = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $esc);
            $esc = preg_replace('/__(.+?)__/s', '<u>$1</u>', $esc);
            return $esc;
        };

        $html = '';
        $kvBuffer = [];
        $flushKv = static function () use (&$kvBuffer, &$html, $formatInline): void {
            if (empty($kvBuffer)) return;
            $html .= '<table class="surat-kv-table" style="width:100%;border-collapse:collapse;margin:8px 0 10px 18px;">';
            foreach ($kvBuffer as [$k, $v]) {
                $html .= '<tr>'
                       . '<td style="width:170px;vertical-align:top;padding:2px 6px 2px 0;">' . $formatInline($k) . '</td>'
                       . '<td style="width:14px;vertical-align:top;padding:2px 4px;">:</td>'
                       . '<td style="vertical-align:top;padding:2px 0;">' . $formatInline($v) . '</td>'
                       . '</tr>';
            }
            $html .= '</table>';
            $kvBuffer = [];
        };

        foreach ($lines as $line) {
            if (strpos($line, '::') !== false) {
                [$k, $v] = array_map('trim', explode('::', $line, 2));
                if ($k !== '') {
                    $kvBuffer[] = [$k, $v];
                    continue;
                }
            }
            $flushKv();
            if (trim($line) === '') {
                $html .= '<div style="height:10px;"></div>';
            } else {
                $html .= '<div style="text-align:justify;">' . $formatInline($line) . '</div>';
            }
        }
        $flushKv();

        return $html;
    }

    private static function seedDefaultTemplates(): void
    {
        foreach (['yayasan', 'sekolah'] as $sc) {
            $cfg = self::db()->find("SELECT templates_seeded FROM `persuratan_pengaturan` WHERE scope = ? LIMIT 1", [$sc]);
            if ($cfg && (int)($cfg['templates_seeded'] ?? 0) === 1) {
                continue;
            }
            $existingCnt = self::db()->find("SELECT COUNT(*) as c FROM `persuratan_template` WHERE scope = ?", [$sc]);
            if ((int)($existingCnt['c'] ?? 0) > 0) {
                self::db()->query("UPDATE `persuratan_pengaturan` SET templates_seeded = 1 WHERE scope = ?", [$sc]);
                continue;
            }

            $jenisRows = self::db()->findAll("SELECT id, kode_surat FROM `persuratan_jenis` WHERE scope = ?", [$sc]);
            $jenisMap = [];
            foreach ($jenisRows as $jr) {
                $jenisMap[$jr['kode_surat']] = (int)$jr['id'];
            }

            $starters = ($sc === 'sekolah') ? [
                [
                    'nama_template'    => 'Surat Keterangan Siswa Aktif',
                    'deskripsi'        => 'Judul tengah + tabel biodata siswa + tanggal & TTD di kanan bawah.',
                    'jenis_id'         => $jenisMap['KET'] ?? null,
                    'target_source'    => 'siswa',
                    'default_perihal'  => 'Surat Keterangan Siswa Aktif a.n. {{nama_siswa}}',
                    'default_lampiran' => '-',
                    'isi_template'     => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nYang bertanda tangan di bawah ini Kepala {{unit_sekolah}}, menerangkan dengan sesungguhnya bahwa:\n\nNama Lengkap :: **{{nama_siswa}}**\nNIS / NISN :: {{nis_nisn}}\nTempat, Tanggal Lahir :: {{ttl}}\nKelas :: {{kelas}}\nNama Orang Tua / Wali :: {{nama_ortu}}\n\nAdalah benar peserta didik aktif pada {{unit_sekolah}} Tahun Pelajaran {{tahun_pelajaran}} dan berkelakuan baik.\n\nSurat keterangan ini dibuat untuk keperluan **{{keperluan}}**. Demikian untuk dapat dipergunakan sebagaimana mestinya.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
                    'fields' => [
                        ['key' => 'unit_sekolah', 'label' => 'Nama Unit Sekolah', 'type' => 'text', 'default_value' => 'SDIT Bina Insan Palu', 'required' => true],
                        ['key' => 'nama_siswa', 'label' => 'Nama Siswa', 'type' => 'text', 'placeholder' => 'Nama lengkap siswa', 'required' => true],
                        ['key' => 'nis_nisn', 'label' => 'NIS / NISN', 'type' => 'text', 'placeholder' => 'Contoh: 1234 / 0098765432', 'required' => false],
                        ['key' => 'ttl', 'label' => 'Tempat, Tanggal Lahir', 'type' => 'text', 'placeholder' => 'Palu, 12 Mei 2015', 'required' => false],
                        ['key' => 'kelas', 'label' => 'Kelas', 'type' => 'text', 'placeholder' => 'Contoh: V (Lima)', 'required' => true],
                        ['key' => 'nama_ortu', 'label' => 'Nama Orang Tua / Wali', 'type' => 'text', 'placeholder' => 'Nama ayah/ibu/wali', 'required' => false],
                        ['key' => 'tahun_pelajaran', 'label' => 'Tahun Pelajaran', 'type' => 'text', 'default_value' => '2026/2027', 'required' => true],
                        ['key' => 'keperluan', 'label' => 'Keperluan Surat', 'type' => 'text', 'placeholder' => 'Contoh: Pengajuan Beasiswa / Mutasi', 'required' => true],
                    ],
                    'layout' => [
                        'header_mode'   => 'judul_tengah',
                        'judul_surat'   => 'SURAT KETERANGAN',
                        'show_kepada'   => false,
                        'ttd_position'  => 'kanan',
                        'ttd_show_date' => true,
                        'logo_position' => 'kiri_kanan',
                    ],
                ],
                [
                    'nama_template'    => 'Surat Tugas Guru / Pegawai',
                    'deskripsi'        => 'Format Surat Tugas dengan judul tengah dan rincian kegiatan.',
                    'jenis_id'         => $jenisMap['ST'] ?? null,
                    'target_source'    => 'pegawai',
                    'default_perihal'  => 'Surat Tugas {{nama_kegiatan}}',
                    'default_lampiran' => '-',
                    'isi_template'     => "Yang bertanda tangan di bawah ini Kepala Sekolah memberikan tugas kepada:\n\nNama Pegawai :: **{{nama_pegawai}}**\nJabatan / Unit :: {{jabatan}}\n\nUntuk melaksanakan tugas mengikuti kegiatan **{{nama_kegiatan}}**, yang insyaAllah akan dilaksanakan pada:\n\nHari / Tanggal :: {{hari_tanggal}}\nWaktu :: {{waktu}}\nTempat :: {{tempat}}\n\nDemikian surat tugas ini dibuat agar dilaksanakan dengan penuh tanggung jawab dan melaporkan hasilnya setelah kegiatan selesai.",
                    'fields' => [
                        ['key' => 'nama_pegawai', 'label' => 'Nama Guru / Pegawai', 'type' => 'text', 'placeholder' => 'Bisa lebih dari satu nama', 'required' => true],
                        ['key' => 'jabatan', 'label' => 'Jabatan / Amanah', 'type' => 'text', 'default_value' => 'Guru Kelas / Bidang Studi', 'required' => true],
                        ['key' => 'nama_kegiatan', 'label' => 'Nama Kegiatan', 'type' => 'text', 'placeholder' => 'Contoh: Workshop Kurikulum Merdeka', 'required' => true],
                        ['key' => 'hari_tanggal', 'label' => 'Hari / Tanggal', 'type' => 'text', 'placeholder' => 'Senin, 15 Desember 2026', 'required' => true],
                        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'text', 'default_value' => '08.00 WITA – Selesai', 'required' => true],
                        ['key' => 'tempat', 'label' => 'Tempat Pelaksanaan', 'type' => 'text', 'placeholder' => 'Aula / Lokasi kegiatan', 'required' => true],
                    ],
                    'layout' => [
                        'header_mode'   => 'judul_tengah',
                        'judul_surat'   => 'SURAT TUGAS',
                        'show_kepada'   => false,
                        'ttd_position'  => 'kanan',
                        'ttd_show_date' => true,
                        'logo_position' => 'kiri',
                    ],
                ],
                [
                    'nama_template'    => 'Surat Undangan Resmi',
                    'deskripsi'        => 'Format surat resmi standar: Nomor kiri, Tanggal kanan atas, Kepada Yth.',
                    'jenis_id'         => $jenisMap['UND'] ?? null,
                    'default_perihal'  => 'Undangan {{nama_agenda}}',
                    'default_lampiran' => '-',
                    'isi_template'     => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nPuji syukur ke hadirat Allah SWT atas segala limpahan rahmat dan hidayah-Nya. Sehubungan dengan akan dilaksanakannya kegiatan **{{nama_agenda}}**, kami mengundang Bapak/Ibu untuk berkenan hadir pada:\n\nHari / Tanggal :: {{hari_tanggal}}\nWaktu :: {{waktu}}\nTempat :: {{tempat}}\nAgenda :: {{nama_agenda}}\n\nDemikian undangan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu kami ucapkan terima kasih.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
                    'fields' => [
                        ['key' => 'nama_agenda', 'label' => 'Nama Rapat / Agenda', 'type' => 'text', 'placeholder' => 'Contoh: Rapat Evaluasi Semester Ganjil', 'required' => true],
                        ['key' => 'hari_tanggal', 'label' => 'Hari / Tanggal', 'type' => 'text', 'placeholder' => 'Sabtu, 20 Desember 2026', 'required' => true],
                        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'text', 'default_value' => '08.30 WITA – Selesai', 'required' => true],
                        ['key' => 'tempat', 'label' => 'Tempat', 'type' => 'text', 'placeholder' => 'Ruang Rapat Utama', 'required' => true],
                    ],
                    'layout' => [
                        'header_mode'   => 'resmi_kanan',
                        'show_kepada'   => true,
                        'ttd_position'  => 'kanan',
                        'ttd_show_date' => false,
                        'logo_position' => 'kiri_kanan',
                    ],
                ],
            ] : [
                [
                    'nama_template'    => 'Surat Tugas Yayasan',
                    'deskripsi'        => 'Format Surat Tugas pengurus Yayasan dengan judul tengah.',
                    'jenis_id'         => $jenisMap['ST'] ?? null,
                    'target_source'    => 'pegawai',
                    'default_perihal'  => 'Surat Tugas {{nama_kegiatan}}',
                    'default_lampiran' => '-',
                    'isi_template'     => "Pengurus Yayasan Bina Insan Palu menugaskan kepada:\n\nNama :: **{{nama_pegawai}}**\nJabatan / Unit :: {{jabatan}}\n\nUntuk melaksanakan tugas: **{{nama_kegiatan}}** pada:\n\nHari / Tanggal :: {{hari_tanggal}}\nTempat :: {{tempat}}\n\nDemikian surat tugas ini dibuat untuk dilaksanakan dengan sebaik-baiknya.",
                    'fields' => [
                        ['key' => 'nama_pegawai', 'label' => 'Nama Pegawai / Pengurus', 'type' => 'text', 'required' => true],
                        ['key' => 'jabatan', 'label' => 'Jabatan / Unit', 'type' => 'text', 'required' => true],
                        ['key' => 'nama_kegiatan', 'label' => 'Uraian Tugas / Kegiatan', 'type' => 'text', 'required' => true],
                        ['key' => 'hari_tanggal', 'label' => 'Hari / Tanggal', 'type' => 'text', 'required' => true],
                        ['key' => 'tempat', 'label' => 'Tempat', 'type' => 'text', 'required' => true],
                    ],
                    'layout' => [
                        'header_mode'   => 'judul_tengah',
                        'judul_surat'   => 'SURAT TUGAS',
                        'show_kepada'   => false,
                        'ttd_position'  => 'kanan',
                        'ttd_show_date' => true,
                        'logo_position' => 'kiri_kanan',
                    ],
                ],
                [
                    'nama_template'    => 'Surat Undangan Yayasan (2 TTD)',
                    'deskripsi'        => 'Contoh layout 2 kolom tanda tangan (Sekretaris & Ketua Yayasan).',
                    'jenis_id'         => $jenisMap['UND'] ?? null,
                    'default_perihal'  => 'Undangan {{nama_agenda}}',
                    'default_lampiran' => '-',
                    'isi_template'     => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nDengan hormat, kami mengundang Bapak/Ibu untuk menghadiri **{{nama_agenda}}** yang insyaAllah dilaksanakan pada:\n\nHari / Tanggal :: {{hari_tanggal}}\nWaktu :: {{waktu}}\nTempat :: {{tempat}}\n\nDemikian undangan ini disampaikan. Atas kehadirannya kami ucapkan jazakumullahu khairan.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
                    'fields' => [
                        ['key' => 'nama_agenda', 'label' => 'Agenda / Kegiatan', 'type' => 'text', 'required' => true],
                        ['key' => 'hari_tanggal', 'label' => 'Hari / Tanggal', 'type' => 'text', 'required' => true],
                        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'text', 'default_value' => '09.00 WITA – Selesai', 'required' => true],
                        ['key' => 'tempat', 'label' => 'Tempat', 'type' => 'text', 'required' => true],
                    ],
                    'layout' => [
                        'header_mode'   => 'resmi_kanan',
                        'show_kepada'   => true,
                        'ttd_position'  => 'dua_kolom',
                        'ttd2_prefix'   => 'Mengetahui,',
                        'ttd2_jabatan'  => 'Sekretaris Yayasan',
                        'ttd2_nama'     => '',
                        'logo_position' => 'kiri_kanan',
                    ],
                ],
            ];

            foreach ($starters as $st) {
                try {
                    self::saveTemplate($sc, [
                        'jenis_id'         => $st['jenis_id'],
                        'target_source'    => $st['target_source'] ?? 'none',
                        'nama_template'    => $st['nama_template'],
                        'deskripsi'        => $st['deskripsi'],
                        'default_perihal'  => $st['default_perihal'],
                        'default_lampiran' => $st['default_lampiran'],
                        'isi_template'     => $st['isi_template'],
                        'fields_json'      => json_encode($st['fields'], JSON_UNESCAPED_UNICODE),
                        'layout_json'      => json_encode($st['layout'], JSON_UNESCAPED_UNICODE),
                        'is_active'        => 1,
                    ]);
                } catch (Throwable $e) {}
            }

            self::db()->query("UPDATE `persuratan_pengaturan` SET templates_seeded = 1 WHERE scope = ?", [$sc]);
        }
    }

    /**
     * Format tanggal Y-m-d ke format Indonesia ("12 Mei 2015")
     */
    private static function formatDateId(?string $ymd): string
    {
        $raw = trim((string)$ymd);
        if ($raw === '' || $raw === '0000-00-00') {
            return '';
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return $raw;
        }
        $bulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        return date('j', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
    }

    /**
     * Cari data Siswa atau Guru/Pegawai untuk auto-fill template Surat Keluar
     */
    public static function searchSubjectForTemplate(string $type, string $unit = '', string $query = '', int $limit = 40): array
    {
        self::ensureSchema();
        $limit = max(10, min(100, $limit));
        $qTrim = trim($query);
        $unitUpper = strtoupper(trim($unit));

        if ($type === 'siswa') {
            $taRow = self::db()->find("SELECT id, nama_tahun FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);
            $taNama = trim((string)($taRow['nama_tahun'] ?? ''));

            $schoolNames = [];
            try {
                $sRows = self::db()->findAll("SELECT setting_key, setting_value FROM `settings` WHERE setting_key LIKE 'nama_sekolah_%'");
                foreach ($sRows as $sr) {
                    $schoolNames[$sr['setting_key']] = trim((string)$sr['setting_value']);
                }
            } catch (Throwable $e) {}

            $where = ["is_active = 1"];
            $params = [];

            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) as c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $where[] = "tahun_akademik_id = ?";
                    $params[] = $taId;
                }
            }

            if ($unitUpper !== '' && $unitUpper !== 'YAYASAN') {
                if ($unitUpper === 'PAUD') {
                    $where[] = "(UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB'))";
                } else {
                    $where[] = "UPPER(TRIM(jenjang)) = ?";
                    $params[] = $unitUpper;
                }
            }

            if ($qTrim !== '') {
                $like = '%' . $qTrim . '%';
                $where[] = "(nama_lengkap LIKE ? OR nama LIKE ? OR nis LIKE ? OR nisn LIKE ? OR kelas LIKE ?)";
                array_push($params, $like, $like, $like, $like, $like);
            }

            $whereSql = implode(' AND ', $where);
            $rows = self::db()->findAll("
                SELECT *
                FROM `siswa`
                WHERE {$whereSql}
                ORDER BY kelas ASC, COALESCE(NULLIF(TRIM(nama_lengkap), ''), nama) ASC
                LIMIT {$limit}
            ", $params);

            $items = [];
            foreach ($rows as $r) {
                $namaSiswa = trim((string)($r['nama_lengkap'] ?? ($r['nama'] ?? '')));
                if ($namaSiswa === '') {
                    $namaSiswa = trim((string)($r['nama'] ?? ''));
                }
                $nis = trim((string)($r['nis'] ?? ''));
                $nisn = trim((string)($r['nisn'] ?? ''));
                $nisNisn = implode(' / ', array_values(array_filter([$nis, $nisn], fn($v) => $v !== '')));
                $tmpLahir = trim((string)($r['tempat_lahir'] ?? ''));
                $tglRaw = trim((string)($r['tanggal_lahir'] ?? ($r['tgl_lahir'] ?? '')));
                $tglFmt = self::formatDateId($tglRaw);
                $ttl = implode(', ', array_values(array_filter([$tmpLahir, $tglFmt], fn($v) => $v !== '')));
                $jenj = strtoupper(trim((string)($r['jenjang'] ?? 'SD')));
                $kelas = trim((string)($r['kelas'] ?? ''));
                $ortu = trim((string)($r['nama_ayah'] ?: ($r['nama_ibu'] ?? '')));
                $jkRaw = strtoupper(trim((string)($r['jenis_kelamin'] ?? '')));
                $jk = ($jkRaw === 'P' || str_contains($jkRaw, 'PEREMPUAN')) ? 'Perempuan' : 'Laki-laki';
                $unitSekolah = $schoolNames["nama_sekolah_{$jenj}"] ?? (($jenj === 'SD') ? 'SDIT Bina Insan Palu' : "{$jenj} IT Bina Insan Palu");
                $thnAjar = trim((string)($r['tahun_ajaran'] ?: ($taNama ?: (date('Y') . '/' . (date('Y') + 1)))));

                $metaParts = array_values(array_filter([
                    $kelas !== '' ? "Kelas {$kelas}" : $jenj,
                    $nisn !== '' ? "NISN: {$nisn}" : ($nis !== '' ? "NIS: {$nis}" : ''),
                ]));

                $items[] = [
                    'id'       => (int)$r['id'],
                    'label'    => $namaSiswa . (!empty($metaParts) ? ' (' . implode(' • ', $metaParts) . ')' : ''),
                    'sublabel' => $jenj . ($ortu !== '' ? " • Orang Tua: {$ortu}" : ''),
                    'fields'   => [
                        'nama_siswa'           => $namaSiswa,
                        'nama_lengkap'         => $namaSiswa,
                        'nama'                 => $namaSiswa,
                        'siswa'                => $namaSiswa,
                        'nis'                  => $nis,
                        'nisn'                 => $nisn,
                        'nis_nisn'             => $nisNisn ?: '-',
                        'tempat_lahir'         => $tmpLahir,
                        'tanggal_lahir'        => $tglFmt,
                        'ttl'                  => $ttl ?: '-',
                        'tempat_tanggal_lahir' => $ttl ?: '-',
                        'jenis_kelamin'        => $jk,
                        'kelas'                => $kelas,
                        'jenjang'              => $jenj,
                        'unit_sekolah'         => $unitSekolah,
                        'nama_sekolah'         => $unitSekolah,
                        'tahun_pelajaran'      => $thnAjar,
                        'tahun_ajaran'         => $thnAjar,
                        'nama_ayah'            => trim((string)($r['nama_ayah'] ?? '')),
                        'nama_ibu'             => trim((string)($r['nama_ibu'] ?? '')),
                        'nama_ortu'            => $ortu,
                        'orang_tua'            => $ortu,
                        'nama_wali'            => $ortu,
                        'alamat'               => trim((string)($r['alamat'] ?? '')),
                        'no_nik'               => trim((string)($r['no_nik'] ?? '')),
                        'no_hp'                => trim((string)($r['no_hp'] ?? '')),
                    ],
                ];
            }
            return $items;
        }

        if ($type === 'pegawai') {
            $where = ["p.is_active = 1"];
            $params = [];

            if ($unitUpper !== '' && $unitUpper !== 'YAYASAN') {
                $where[] = "(p.unit_tugas IS NULL OR TRIM(p.unit_tugas) = '' OR LOWER(p.unit_tugas) LIKE ?)";
                $params[] = '%' . strtolower($unitUpper) . '%';
            }

            if ($qTrim !== '') {
                $like = '%' . $qTrim . '%';
                $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.nik LIKE ? OR p.jabatan LIKE ? OR p.unit_tugas LIKE ?)";
                array_push($params, $like, $like, $like, $like, $like);
            }

            $whereSql = implode(' AND ', $where);
            $rows = self::db()->findAll("
                SELECT p.*
                FROM `pegawai` p
                WHERE {$whereSql}
                ORDER BY p.nama ASC
                LIMIT {$limit}
            ", $params);

            $items = [];
            foreach ($rows as $r) {
                $namaRaw = trim((string)($r['nama'] ?? ''));
                $gelar = trim((string)($r['gelar'] ?? ''));
                $namaGelar = $namaRaw . ($gelar !== '' && stripos($namaRaw, $gelar) === false ? ', ' . $gelar : '');
                $niy = trim((string)($r['niy'] ?? ''));
                $jabatan = trim((string)($r['jabatan'] ?? '')) ?: trim((string)($r['jenis_pegawai'] ?? 'Guru / Pegawai'));
                $unitTugas = trim((string)($r['unit_tugas'] ?? 'Yayasan'));
                $tmpLahir = trim((string)($r['tempat_lahir'] ?? ''));
                $tglFmt = self::formatDateId($r['tanggal_lahir'] ?? '');
                $ttl = implode(', ', array_values(array_filter([$tmpLahir, $tglFmt], fn($v) => $v !== '')));
                $jkRaw = strtoupper(trim((string)($r['jenis_kelamin'] ?? '')));
                $jk = ($jkRaw === 'P' || str_contains($jkRaw, 'PEREMPUAN')) ? 'Perempuan' : 'Laki-laki';

                $metaParts = array_values(array_filter([
                    $jabatan,
                    $unitTugas !== '' ? $unitTugas : '',
                    $niy !== '' ? "NIY: {$niy}" : '',
                ]));

                $items[] = [
                    'id'       => (int)$r['id'],
                    'label'    => $namaGelar . (!empty($metaParts) ? ' (' . implode(' • ', array_slice($metaParts, 0, 2)) . ')' : ''),
                    'sublabel' => implode(' • ', $metaParts),
                    'fields'   => [
                        'nama_pegawai'         => $namaGelar,
                        'nama_guru'            => $namaGelar,
                        'guru'                 => $namaGelar,
                        'pegawai'              => $namaGelar,
                        'nama'                 => $namaGelar,
                        'nama_tanpa_gelar'     => $namaRaw,
                        'gelar'                => $gelar,
                        'niy'                  => $niy,
                        'nip'                  => $niy,
                        'nik'                  => trim((string)($r['nik'] ?? '')),
                        'tempat_lahir'         => $tmpLahir,
                        'tanggal_lahir'        => $tglFmt,
                        'ttl'                  => $ttl ?: '-',
                        'tempat_tanggal_lahir' => $ttl ?: '-',
                        'jenis_kelamin'        => $jk,
                        'jabatan'              => $jabatan . ($unitTugas !== '' && stripos($jabatan, $unitTugas) === false ? " ({$unitTugas})" : ''),
                        'jabatan_saja'         => $jabatan,
                        'unit_tugas'           => $unitTugas,
                        'unit'                 => $unitTugas,
                        'jenis_pegawai'        => trim((string)($r['jenis_pegawai'] ?? '')),
                        'status_kerja'         => trim((string)($r['status_kerja'] ?? ($r['status_pegawai'] ?? ''))),
                        'no_wa'                => trim((string)($r['no_wa'] ?? ($r['no_hp'] ?? ''))),
                        'no_hp'                => trim((string)($r['no_wa'] ?? ($r['no_hp'] ?? ''))),
                        'email'                => trim((string)($r['email'] ?? '')),
                        'alamat'               => trim((string)($r['alamat_domisili'] ?? ($r['alamat_ktp'] ?? ($r['alamat'] ?? '')))),
                        'alamat_domisili'      => trim((string)($r['alamat_domisili'] ?? '')),
                        'alamat_ktp'           => trim((string)($r['alamat_ktp'] ?? '')),
                    ],
                ];
            }
            return $items;
        }

        return [];
    }
}
