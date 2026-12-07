<?php
/**
 * Settings Controller (Refactored for split tabs)
 */

class SettingsController
{
    /**
     * Helper to load settings from DB
     */
    private static function getSettings(): array
    {
        $db = Database::getInstance();
        $settingsRows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        
        $settings = [];
        foreach ($settingsRows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        // Define default values if not exists
        $settings['academic_year'] = $settings['academic_year'] ?? '';
        $settings['app_name'] = $settings['app_name'] ?? 'Portal BIP';
        $settings['data_period_start'] = $settings['data_period_start'] ?? '';
        $settings['data_period_end'] = $settings['data_period_end'] ?? '';
        $settings['app_logo'] = $settings['app_logo'] ?? '';
        $settings['app_favicon'] = $settings['app_favicon'] ?? '';

        // Default Unit Info & Kepala Sekolah (PAUD, SD, SMP, SMA)
        $units = ['PAUD', 'SD', 'SMP', 'SMA'];
        foreach ($units as $u) {
            $defaultNama = ($u === 'SD') ? 'SD ISLAM TERPADU BINA INSAN PALU' : "{$u} IT BINA INSAN PALU";
            $settings["nama_sekolah_{$u}"] = $settings["nama_sekolah_{$u}"] ?? $defaultNama;
            $settings["logo_unit_{$u}"] = $settings["logo_unit_{$u}"] ?? '';
            $settings["kepala_sekolah_{$u}"] = $settings["kepala_sekolah_{$u}"] ?? ($u === 'SD' ? 'FENI, S.Pd.I' : '');
            $settings["nip_kepala_sekolah_{$u}"] = $settings["nip_kepala_sekolah_{$u}"] ?? '';
        }

        // Default Kop Surat & Footer Gambar untuk seluruh persuratan sistem (Yayasan, PAUD, SD, SMP, SMA)
        foreach (['YAYASAN', 'PAUD', 'SD', 'SMP', 'SMA'] as $su) {
            $settings["kop_surat_{$su}"] = $settings["kop_surat_{$su}"] ?? ($settings["kop_unit_{$su}"] ?? '');
            $settings["footer_surat_{$su}"] = $settings["footer_surat_{$su}"] ?? '';
        }

        return $settings;
    }

    /**
     * Default index -> redirects to identitas
     */
    public static function index(): void
    {
        RBAC::redirectToFirstAllowedOr403([
            'settings.identitas.view' => 'pengaturan-sistem/identitas',
            'settings.master.view'    => 'pengaturan-sistem/master-pegawai',
            'settings.wa.view'        => 'pengaturan-sistem/wa-gateway',
            'settings.logs.view'      => 'pengaturan-sistem/log-aktivitas',
            'settings.reset'          => 'pengaturan-sistem/reset-data',
        ]);
    }

    /**
     * Identitas Sekolah
     */
    public static function identitas(): void
    {
        $pageTitle = 'Identitas Sekolah';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Identitas Sekolah']];
        $settings = self::getSettings();
        
        $extraJs = '
        <script>
            function previewImage(input, imgId) {
                if (input.files && input.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var img = document.getElementById(imgId);
                        img.src = e.target.result;
                        img.classList.remove("hidden");
                    }
                    reader.readAsDataURL(input.files[0]);
                }
            }
        </script>';

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/identitas.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Akademik List & View
     */
    public static function akademik(): void
    {
        $pageTitle = 'Tahun Akademik';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Tahun Akademik']];
        $settings = self::getSettings();
        
        $db = Database::getInstance();
        $tahun_akademik = $db->findAll("SELECT * FROM tahun_akademik ORDER BY created_at DESC");

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/akademik.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Store new Academic Year
     */
    public static function storeAkademik(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $db = Database::getInstance();
        $nama_tahun = trim($_POST['nama_tahun'] ?? '');
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';

        if (empty($nama_tahun) || empty($tanggal_mulai) || empty($tanggal_selesai)) {
            $_SESSION['flash_error'] = 'Semua field wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        // If this is the first entry, make it active
        $count = $db->count('tahun_akademik');
        $is_active = ($count === 0) ? 1 : 0;

        $db->insert('tahun_akademik', [
            'nama_tahun' => $nama_tahun,
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai,
            'is_active' => $is_active
        ]);

        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, created_at) VALUES (?, ?, ?, NOW())", [Auth::id(), 'CREATE', 'tahun_akademik']);
        $_SESSION['flash_success'] = 'Tahun Akademik berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/akademik'));
        exit;
    }

    /**
     * Set Academic Year Active
     */
    public static function setAktifAkademik(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $db = Database::getInstance();
        
        // Reset all to inactive
        $db->query("UPDATE tahun_akademik SET is_active = 0");
        
        // Set selected to active
        $db->query("UPDATE tahun_akademik SET is_active = 1 WHERE id = ?", [$id]);
        
        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, new_value, created_at) VALUES (?, ?, ?, ?, NOW())", [Auth::id(), 'SET_ACTIVE', 'tahun_akademik', json_encode(['id' => $id])]);
        SecurityHelper::cacheForget('sys_boot_settings');
        unset($_SESSION['_sys_boot_cache']);
        $_SESSION['flash_success'] = 'Tahun Akademik berhasil diaktifkan.';
        header('Location: ' . url('pengaturan-sistem/akademik'));
        exit;
    }

    /**
     * Edit Academic Year View
     */
    public static function editAkademik(int $id): void
    {
        $db = Database::getInstance();
        $ta = $db->find("SELECT * FROM tahun_akademik WHERE id = ?", [$id]);
        
        if (!$ta) {
            $_SESSION['flash_error'] = 'Data tidak ditemukan.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $pageTitle = 'Edit Tahun Akademik';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Tahun Akademik', 'url' => url('pengaturan-sistem/akademik')], ['label' => 'Edit']];
        
        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/edit-akademik.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Update Academic Year
     */
    public static function updateAkademik(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $db = Database::getInstance();
        $nama_tahun = trim($_POST['nama_tahun'] ?? '');
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';

        if (empty($nama_tahun) || empty($tanggal_mulai) || empty($tanggal_selesai)) {
            $_SESSION['flash_error'] = 'Semua field wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/akademik/edit/' . $id));
            exit;
        }

        $db->update('tahun_akademik', [
            'nama_tahun' => $nama_tahun,
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai
        ], 'id = ?', [$id]);

        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, created_at) VALUES (?, ?, ?, NOW())", [Auth::id(), 'UPDATE', 'tahun_akademik']);
        $_SESSION['flash_success'] = 'Tahun Akademik berhasil diperbarui.';
        header('Location: ' . url('pengaturan-sistem/akademik'));
        exit;
    }

    /**
     * Delete Academic Year
     */
    public static function deleteAkademik(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $db = Database::getInstance();
        $year = $db->find("SELECT * FROM tahun_akademik WHERE id = ?", [$id]);
        
        if (!$year) {
            $_SESSION['flash_error'] = 'Data tidak ditemukan.';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        if ($year['is_active']) {
            $_SESSION['flash_error'] = 'Tidak dapat menghapus tahun akademik yang sedang aktif!';
            header('Location: ' . url('pengaturan-sistem/akademik'));
            exit;
        }

        $db->delete('tahun_akademik', 'id = ?', [$id]);
        
        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, created_at) VALUES (?, ?, ?, NOW())", [Auth::id(), 'DELETE', 'tahun_akademik']);
        $_SESSION['flash_success'] = 'Tahun Akademik berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/akademik'));
        exit;
    }

    /**
     * Master Pegawai (Unit Tugas & Jabatan) View
     */
    public static function masterPegawai(): void
    {
        $pageTitle = 'Referensi Pegawai';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Referensi Pegawai']];
        
        $db = Database::getInstance();
        
        // Auto create tables if not exists
        try {
            $db->find("SELECT 1 FROM master_unit_tugas LIMIT 1");
        } catch (Exception $e) {
            $db->getConnection()->exec("CREATE TABLE IF NOT EXISTS `master_unit_tugas` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP)");
        }
        try {
            $db->find("SELECT 1 FROM master_jabatan LIMIT 1");
            $cols = $db->findAll("SHOW COLUMNS FROM master_jabatan LIKE 'kategori'");
            if (empty($cols)) {
                $db->getConnection()->exec("ALTER TABLE `master_jabatan` ADD COLUMN `kategori` VARCHAR(50) NOT NULL DEFAULT 'support_system' AFTER `nama`");
                $db->getConnection()->exec("UPDATE `master_jabatan` SET `kategori` = 'guru' WHERE (LOWER(`nama`) LIKE '%guru%' OR LOWER(`nama`) LIKE '%wali kelas%' OR LOWER(`nama`) LIKE '%wakakum%' OR LOWER(`nama`) LIKE '%kepala sekolah%') AND (`kategori` = 'support_system' OR `kategori` IS NULL OR `kategori` = '')");
            }
        } catch (Exception $e) {
            $db->getConnection()->exec("CREATE TABLE IF NOT EXISTS `master_jabatan` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `kategori` VARCHAR(50) NOT NULL DEFAULT 'support_system', `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP)");
        }
        
        try {
            $db->find("SELECT 1 FROM master_golongan LIMIT 1");
        } catch (Exception $e) {
            $db->getConnection()->exec("CREATE TABLE IF NOT EXISTS `master_golongan` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `keterangan` VARCHAR(255) DEFAULT NULL, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP)");
        }
        
        $unit_tugas = $db->findAll("SELECT * FROM master_unit_tugas ORDER BY nama ASC");
        $jabatan = $db->findAll("SELECT * FROM master_jabatan ORDER BY nama ASC");
        $status_kerja = $db->findAll("SELECT * FROM master_status_kerja ORDER BY nama ASC");
        $jenis_pegawai = $db->findAll("SELECT * FROM master_jenis_pegawai ORDER BY nama ASC");
        $golongan = $db->findAll("SELECT * FROM master_golongan ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/master-pegawai.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Store Unit Tugas
     */
    public static function storeUnitTugas(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama Unit Tugas wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->insert('master_unit_tugas', ['nama' => $nama]);
        
        $_SESSION['flash_success'] = 'Unit Tugas berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Delete Unit Tugas
     */
    public static function deleteUnitTugas(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->delete('master_unit_tugas', 'id = ?', [$id]);
        
        $_SESSION['flash_success'] = 'Unit Tugas berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Store Jabatan
     */
    public static function storeJabatan(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama Jabatan wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $kategori = trim($_POST['kategori'] ?? 'support_system');
        if (!in_array($kategori, ['support_system', 'guru'])) {
            $kategori = 'support_system';
        }

        $db = Database::getInstance();
        $db->insert('master_jabatan', [
            'nama' => $nama,
            'kategori' => $kategori
        ]);
        
        $_SESSION['flash_success'] = 'Jabatan berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Update Kategori Jabatan (support_system vs guru)
     */
    public static function updateKategoriJabatan(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $kategori = trim($_POST['kategori'] ?? '');
        if (!in_array($kategori, ['support_system', 'guru'])) {
            $_SESSION['flash_error'] = 'Pilihan kategori jabatan tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->update('master_jabatan', ['kategori' => $kategori], 'id = ?', [$id]);
        
        $label = ($kategori === 'guru') ? 'Guru (Pendidik)' : 'Support System';
        $_SESSION['flash_success'] = "Kategori jabatan berhasil diubah menjadi {$label}.";
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Delete Jabatan
     */
    public static function deleteJabatan(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->delete('master_jabatan', 'id = ?', [$id]);
        
        $_SESSION['flash_success'] = 'Jabatan berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Store Status Kerja
     */
    public static function storeStatusKerja(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama Status Kerja wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->insert('master_status_kerja', ['nama' => $nama]);
        $_SESSION['flash_success'] = 'Status Kerja berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Delete Status Kerja
     */
    public static function deleteStatusKerja(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->delete('master_status_kerja', 'id = ?', [$id]);
        $_SESSION['flash_success'] = 'Status Kerja berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Store Jenis Pegawai
     */
    public static function storeJenisPegawai(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama Jenis Pegawai wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->insert('master_jenis_pegawai', ['nama' => $nama]);
        $_SESSION['flash_success'] = 'Jenis Pegawai berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Delete Jenis Pegawai
     */
    public static function deleteJenisPegawai(int $id): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->delete('master_jenis_pegawai', 'id = ?', [$id]);
        $_SESSION['flash_success'] = 'Jenis Pegawai berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Store Golongan Pegawai
     */
    public static function storeGolongan(): void
    {
        if (!CSRF::validate()) {
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        if ($nama === '') {
            $_SESSION['flash_error'] = 'Nama Golongan wajib diisi.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        try {
            $db->getConnection()->exec("CREATE TABLE IF NOT EXISTS `master_golongan` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `keterangan` VARCHAR(255) DEFAULT NULL, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP)");
        } catch (Throwable $e) {}

        $db->insert('master_golongan', [
            'nama'       => $nama,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ]);
        $_SESSION['flash_success'] = 'Golongan pegawai berhasil ditambahkan.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Delete Golongan Pegawai
     */
    public static function deleteGolongan(int $id): void
    {
        if (!CSRF::validate()) {
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/master-pegawai'));
            exit;
        }

        $db = Database::getInstance();
        $db->delete('master_golongan', 'id = ?', [$id]);
        $_SESSION['flash_success'] = 'Golongan pegawai berhasil dihapus.';
        header('Location: ' . url('pengaturan-sistem/master-pegawai'));
        exit;
    }

    /**
     * Reset Data View
     */
    public static function resetDataView(): void
    {
        $pageTitle = 'Reset Data';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Reset Data']];
        
        $extraJs = '
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            function toggleSelectAll(source) {
                checkboxes = document.getElementsByName("tables[]");
                for(var i=0, n=checkboxes.length; i<n; i++) {
                    checkboxes[i].checked = source.checked;
                }
            }
            
            function confirmReset(event) {
                event.preventDefault();
                let selected = false;
                let checkboxes = document.getElementsByName("tables[]");
                for(var i=0, n=checkboxes.length; i<n; i++) {
                    if(checkboxes[i].checked) selected = true;
                }
                
                if(!selected) {
                    Swal.fire({icon: "error", title: "Oops...", text: "Pilih setidaknya satu data untuk direset!"});
                    return;
                }
                
                Swal.fire({
                    title: "Apakah Anda Yakin?",
                    text: "Data yang dicentang akan dihapus permanen dan tidak dapat dikembalikan!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#ef4444",
                    cancelButtonColor: "#64748b",
                    confirmButtonText: "Ya, Hapus Data!",
                    cancelButtonText: "Batal"
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById("form-reset-data").submit();
                    }
                });
            }
        </script>';

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/reset_data.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Update settings (Identitas or Akademik based on form inputs)
     */
    public static function update(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem'));
            exit;
        }
        $db = Database::getInstance();
        $keys = ['app_name'];
        $units = ['PAUD', 'SD', 'SMP', 'SMA'];
        foreach ($units as $u) {
            $keys[] = "nama_sekolah_{$u}";
            $keys[] = "kepala_sekolah_{$u}";
            $keys[] = "nip_kepala_sekolah_{$u}";
        }
        
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                $val = trim($_POST[$key]);
                $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = ?", [$key]);
                if ($exists) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $key]);
                } else {
                    $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
                }
            }
        }
        
        // Handle file uploads
        $uploadDir = BASE_PATH . '/public/uploads/settings/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Global Logo
        if (isset($_FILES['app_logo']) && $_FILES['app_logo']['error'] === UPLOAD_ERR_OK) {
            $chk = SecurityHelper::validateUploadedFile($_FILES['app_logo'], ['png', 'jpg', 'jpeg', 'svg', 'webp'], 4 * 1024 * 1024);
            if (!empty($chk['ok'])) {
                $ext = $chk['ext'];
                $filename = 'logo_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['app_logo']['tmp_name'], $uploadDir . $filename)) {
                    $val = '/public/uploads/settings/' . $filename;
                    $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = 'app_logo'");
                    if ($exists) {
                        $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = 'app_logo'", [$val]);
                    } else {
                        $db->query("INSERT INTO settings (setting_key, setting_value) VALUES ('app_logo', ?)", [$val]);
                    }

                    // Sinkronkan ke icon PWA
                    try {
                        self::syncAppIconToPwa($uploadDir . $filename);
                    } catch (\Throwable $e) {}
                }
            }
        }
        
        // Favicon
        if (isset($_FILES['app_favicon']) && $_FILES['app_favicon']['error'] === UPLOAD_ERR_OK) {
            $chk = SecurityHelper::validateUploadedFile($_FILES['app_favicon'], ['png', 'ico', 'svg', 'jpg', 'jpeg', 'webp'], 2 * 1024 * 1024);
            if (!empty($chk['ok'])) {
                $ext = $chk['ext'];
                $filename = 'favicon_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['app_favicon']['tmp_name'], $uploadDir . $filename)) {
                    $val = '/public/uploads/settings/' . $filename;
                    $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = 'app_favicon'");
                    if ($exists) {
                        $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = 'app_favicon'", [$val]);
                    } else {
                        $db->query("INSERT INTO settings (setting_key, setting_value) VALUES ('app_favicon', ?)", [$val]);
                    }

                    // Sinkronkan juga ke icon installer PWA agar otomatis diperbarui dengan resolusi presisi
                    try {
                        self::syncAppIconToPwa($uploadDir . $filename);
                    } catch (\Throwable $e) {}
                }
            }
        }

        // Unit Logos (PAUD, SD, SMP, SMA)
        foreach ($units as $u) {
            $fileKey = "logo_unit_{$u}";
            if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                $chk = SecurityHelper::validateUploadedFile($_FILES[$fileKey], ['png', 'jpg', 'jpeg', 'svg', 'webp'], 4 * 1024 * 1024);
                if (!empty($chk['ok'])) {
                    $ext = $chk['ext'];
                    $filename = "logo_" . strtolower($u) . "_" . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $filename)) {
                        $val = '/public/uploads/settings/' . $filename;
                        $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = ?", [$fileKey]);
                        if ($exists) {
                            $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $fileKey]);
                        } else {
                            $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$fileKey, $val]);
                        }
                    }
                }
            }
        }

        // Kop Surat & Footer Gambar Terpusat (YAYASAN, PAUD, SD, SMP, SMA)
        $upsertSetting = static function (string $key, string $val) use ($db): void {
            $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = ?", [$key]);
            if ($exists) {
                $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $key]);
            } else {
                $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
            }
        };

        $suratUnits = ['YAYASAN', 'PAUD', 'SD', 'SMP', 'SMA'];
        foreach ($suratUnits as $su) {
            $kopKey    = "kop_surat_{$su}";
            $footerKey = "footer_surat_{$su}";
            $persuratanUnitNama = ($su === 'YAYASAN') ? 'Yayasan' : $su;

            // Hapus Kop jika dicentang
            if (!empty($_POST["delete_{$kopKey}"]) && $_POST["delete_{$kopKey}"] === '1') {
                $upsertSetting($kopKey, '');
                if ($su !== 'YAYASAN') {
                    $upsertSetting("kop_unit_{$su}", '');
                }
                try {
                    $db->query("UPDATE persuratan_kop SET kop_gambar = NULL WHERE UPPER(unit_nama) = ?", [$su]);
                } catch (\Throwable $e) {}
            }

            // Upload Kop Surat Gambar (validasi MIME asli + anti-polyglot)
            if (isset($_FILES[$kopKey]) && $_FILES[$kopKey]['error'] === UPLOAD_ERR_OK) {
                $chk = SecurityHelper::validateUploadedFile($_FILES[$kopKey], ['png', 'jpg', 'jpeg', 'webp', 'svg'], 5 * 1024 * 1024);
                if (!empty($chk['ok'])) {
                    $ext = $chk['ext'];
                    $filename = 'kop_' . strtolower($su) . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES[$kopKey]['tmp_name'], $uploadDir . $filename)) {
                        $val = '/public/uploads/settings/' . $filename;
                        $upsertSetting($kopKey, $val);
                        if ($su !== 'YAYASAN') {
                            $upsertSetting("kop_unit_{$su}", $val);
                        }
                        try {
                            $db->query("UPDATE persuratan_kop SET kop_gambar = ? WHERE UPPER(unit_nama) = ?", ['uploads/settings/' . $filename, strtoupper($persuratanUnitNama)]);
                        } catch (\Throwable $e) {}
                    }
                }
            }

            // Hapus Footer jika dicentang
            if (!empty($_POST["delete_{$footerKey}"]) && $_POST["delete_{$footerKey}"] === '1') {
                $upsertSetting($footerKey, '');
            }

            // Upload Footer Surat Gambar (validasi MIME asli + anti-polyglot)
            if (isset($_FILES[$footerKey]) && $_FILES[$footerKey]['error'] === UPLOAD_ERR_OK) {
                $chk = SecurityHelper::validateUploadedFile($_FILES[$footerKey], ['png', 'jpg', 'jpeg', 'webp', 'svg'], 5 * 1024 * 1024);
                if (!empty($chk['ok'])) {
                    $ext = $chk['ext'];
                    $filename = 'footer_' . strtolower($su) . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES[$footerKey]['tmp_name'], $uploadDir . $filename)) {
                        $val = '/public/uploads/settings/' . $filename;
                        $upsertSetting($footerKey, $val);
                    }
                }
            }
        }

        if (class_exists('SuratAssetHelper')) {
            SuratAssetHelper::clearCache();
        }
        SecurityHelper::cacheForget('sys_boot_settings');
        unset($_SESSION['_sys_boot_cache']);

        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, created_at) VALUES (?, ?, ?, NOW())", [Auth::id(), 'UPDATE', 'settings']);
        
        $_SESSION['flash_success'] = 'Pengaturan dan identitas unit berhasil diperbarui.';
        
        // Redirect back safely (anti Open Redirect)
        $referer = SecurityHelper::safeRedirectUrl($_SERVER['HTTP_REFERER'] ?? '', url('pengaturan-sistem/identitas'));
        header('Location: ' . $referer);
        exit;
    }

    /**
     * Server WA Gateway eportal View
     */
    public static function waGateway(): void
    {
        $pageTitle = 'Server WA Gateway eportal';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Server WA Gateway']];
        
        $settings = WaGateway::getSettings();
        $connection = WaGateway::checkConnection();
        $logs = WaGateway::getRecentLogs(30);

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/wa-gateway.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * AJAX: Cek Status Koneksi Live WA Gateway Server
     */
    public static function waStatusAjax(): void
    {
        header('Content-Type: application/json');
        $status = WaGateway::checkLocalServerStatus();
        echo json_encode($status);
        exit;
    }

    /**
     * AJAX: Ambil Gambar QR Code Live
     */
    public static function waQrAjax(): void
    {
        header('Content-Type: application/json');
        $qr = WaGateway::getLocalQrCode();
        echo json_encode($qr);
        exit;
    }

    /**
     * AJAX: Logout / Putuskan Perangkat WhatsApp
     */
    public static function waLogoutAjax(): void
    {
        header('Content-Type: application/json');
        if (!CSRF::validate()) {
            echo json_encode(['success' => false, 'message' => 'Token CSRF tidak valid.']);
            exit;
        }
        $res = WaGateway::logoutLocalServer();
        echo json_encode($res);
        exit;
    }

    /**
     * AJAX: Jalankan Server Node.js di Background
     */
    public static function waStartServerAjax(): void
    {
        header('Content-Type: application/json');
        if (!CSRF::validate()) {
            echo json_encode(['success' => false, 'message' => 'Token CSRF tidak valid.']);
            exit;
        }
        $res = WaGateway::startLocalServer();
        echo json_encode($res);
        exit;
    }

    /**
     * Simpan Perubahan Pengaturan Server WA Gateway
     */
    public static function updateWaGateway(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token CSRF tidak valid.';
            header('Location: ' . url('pengaturan-sistem/wa-gateway'));
            exit;
        }

        $db = Database::getInstance();
        $keys = [
            'wa_gateway_enabled'       => !empty($_POST['wa_gateway_enabled']) ? '1' : '1',
            'wa_gateway_server_name'   => trim($_POST['wa_gateway_server_name'] ?? 'WA Gateway eportal') ?: 'WA Gateway eportal',
            'wa_gateway_provider'      => trim($_POST['wa_gateway_provider'] ?? 'self_hosted') ?: 'self_hosted',
            'wa_gateway_api_url'       => trim($_POST['wa_gateway_api_url'] ?? 'http://127.0.0.1:8001') ?: 'http://127.0.0.1:8001',
            'wa_gateway_api_key'       => trim($_POST['wa_gateway_api_key'] ?? ''),
            'wa_gateway_sender_number' => trim($_POST['wa_gateway_sender_number'] ?? ''),
            'wa_gateway_footer_note'   => trim($_POST['wa_gateway_footer_note'] ?? '')
        ];

        foreach ($keys as $key => $val) {
            $exists = $db->find("SELECT 1 FROM settings WHERE setting_key = ?", [$key]);
            if ($exists) {
                $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$val, $key]);
            } else {
                $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
            }
        }

        $db->query("INSERT INTO audit_logs (user_id, action, entity_type, created_at) VALUES (?, ?, ?, NOW())", [
            Auth::id(), 'UPDATE', 'wa_gateway_settings'
        ]);

        $_SESSION['flash_success'] = 'Konfigurasi Server WA Gateway eportal berhasil diperbarui.';
        header('Location: ' . url('pengaturan-sistem/wa-gateway'));
        exit;
    }

    /**
     * Uji Coba Pengiriman Pesan WhatsApp (Test Send)
     */
    public static function testSendWaGateway(): void
    {
        if (!CSRF::validate()) { 
            if (!empty($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Token CSRF tidak valid.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Token CSRF tidak valid.';
            header('Location: ' . url('pengaturan-sistem/wa-gateway'));
            exit;
        }

        $target = trim($_POST['target_phone'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($target)) {
            $resp = ['success' => false, 'message' => 'Nomor WhatsApp tujuan wajib diisi.'];
        } elseif (empty($message)) {
            $resp = ['success' => false, 'message' => 'Isi pesan uji coba tidak boleh kosong.'];
        } else {
            $resp = WaGateway::send($target, $message, [
                'module'         => 'wa-gateway-test',
                'include_footer' => true
            ]);
        }

        if (!empty($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json');
            echo json_encode($resp);
            exit;
        }

        if ($resp['success']) {
            $_SESSION['flash_success'] = $resp['message'];
        } else {
            $_SESSION['flash_error'] = $resp['message'];
        }

        header('Location: ' . url('pengaturan-sistem/wa-gateway'));
        exit;
    }

    /**
     * Bersihkan Seluruh Riwayat Log Pesan WA Gateway
     */
    public static function clearWaLogs(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token CSRF tidak valid.';
            header('Location: ' . url('pengaturan-sistem/wa-gateway'));
            exit;
        }

        WaGateway::clearLogs();
        $_SESSION['flash_success'] = 'Seluruh riwayat log pengiriman WhatsApp berhasil dibersihkan.';
        header('Location: ' . url('pengaturan-sistem/wa-gateway'));
        exit;
    }

    /**
     * Reset Data logic
     */
    public static function resetData(): void
    {
        if (!CSRF::validate()) { 
            $_SESSION['flash_error'] = 'Token tidak valid.';
            header('Location: ' . url('pengaturan-sistem/reset-data'));
            exit;
        }
        
        if (!isset($_POST['tables']) || !is_array($_POST['tables'])) {
            $_SESSION['flash_error'] = 'Tidak ada data yang dipilih untuk direset.';
            header('Location: ' . url('pengaturan-sistem/reset-data'));
            exit;
        }
        
        $tables = $_POST['tables'];
        $db = Database::getInstance();
        
        try {
            $db->query("SET FOREIGN_KEY_CHECKS = 0");
            foreach ($tables as $table) {
                switch ($table) {
                    case 'siswa':
                        try { $db->query("TRUNCATE TABLE `siswa`"); } catch(Exception $e){}
                        break;
                    case 'guru':
                        try { $db->query("TRUNCATE TABLE `guru`"); } catch(Exception $e){}
                        break;
                    case 'kelas':
                        try { $db->query("TRUNCATE TABLE `kelas`"); } catch(Exception $e){}
                        break;
                    case 'users':
                        try { 
                            $db->query("DELETE FROM `users` WHERE `id` != 1"); 
                            $db->query("DELETE FROM `user_roles` WHERE `user_id` != 1");
                        } catch(Exception $e){}
                        break;
                    case 'audit_logs':
                        try { $db->query("TRUNCATE TABLE `audit_logs`"); } catch(Exception $e){}
                        break;
                }
            }
            $db->query("SET FOREIGN_KEY_CHECKS = 1");
            
            $db->query("INSERT INTO audit_logs (user_id, action, entity_type, new_value, created_at) VALUES (?, ?, ?, ?, NOW())",
                [Auth::id(), 'RESET_DATA', 'system', json_encode(['tables_reset' => $tables])]
            );
            
            $_SESSION['flash_success'] = 'Data yang dipilih berhasil direset.';
        } catch (Exception $e) {
            $db->execute("SET FOREIGN_KEY_CHECKS = 1");
            $_SESSION['flash_error'] = 'Terjadi kesalahan saat mereset data: ' . $e->getMessage();
        }
        
        header('Location: ' . url('pengaturan-sistem/reset-data'));
        exit;
    }

    // =========================================================================
    // REFERENSI PEMBELAJARAN (MASTER MATA PELAJARAN)
    // =========================================================================

    public static function ensureMasterPembelajaranTable(): void
    {
        $db = Database::getInstance();
        $db->getConnection()->exec("
            CREATE TABLE IF NOT EXISTS `master_mata_pelajaran` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kode_mapel` VARCHAR(30) DEFAULT NULL,
                `nama_mapel` VARCHAR(150) NOT NULL,
                `unit` VARCHAR(50) NOT NULL DEFAULT 'Semua Unit',
                `kelompok` VARCHAR(100) NOT NULL DEFAULT 'Umum',
                `urutan` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (`unit`),
                INDEX (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $count = $db->find("SELECT COUNT(*) as c FROM `master_mata_pelajaran`")['c'] ?? 0;
        if ($count == 0) {
            $defaultMapels = [
                // PAI & Keislaman
                ['PAI-01', 'Al-Qur\'an Hadits', 'Semua Unit', 'Keagamaan / PAI', 1],
                ['PAI-02', 'Aqidah Akhlak', 'Semua Unit', 'Keagamaan / PAI', 2],
                ['PAI-03', 'Fiqih', 'Semua Unit', 'Keagamaan / PAI', 3],
                ['PAI-04', 'Sejarah Kebudayaan Islam (SKI)', 'Semua Unit', 'Keagamaan / PAI', 4],
                ['PAI-05', 'Bahasa Arab', 'Semua Unit', 'Keagamaan / PAI', 5],
                ['PAI-06', 'Tahfidz Al-Qur\'an', 'Semua Unit', 'Keagamaan / PAI', 6],
                ['PAI-07', 'Pendidikan Agama Islam & Budi Pekerti', 'Semua Unit', 'Keagamaan / PAI', 7],

                // Nasional & Umum
                ['UM-01', 'Pendidikan Pancasila & Kewarganegaraan (PPKn)', 'Semua Unit', 'Umum', 8],
                ['UM-02', 'Bahasa Indonesia', 'Semua Unit', 'Umum', 9],
                ['UM-03', 'Bahasa Inggris', 'Semua Unit', 'Umum', 10],
                ['UM-04', 'Matematika', 'Semua Unit', 'Umum', 11],
                ['UM-05', 'Ilmu Pengetahuan Alam (IPA)', 'SMP', 'Umum', 12],
                ['UM-06', 'Ilmu Pengetahuan Sosial (IPS)', 'SMP', 'Umum', 13],
                ['UM-07', 'Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'SD', 'Umum', 14],
                ['UM-08', 'Pendidikan Jasmani, Olahraga, & Kesehatan (PJOK)', 'Semua Unit', 'Umum', 15],
                ['UM-09', 'Seni Budaya & Prakarya (SBdP)', 'Semua Unit', 'Umum', 16],
                ['UM-10', 'Informatika / TIK', 'Semua Unit', 'Umum', 17],
                ['UM-11', 'Prakarya & Kewirausahaan', 'SMP', 'Umum', 18],
                ['UM-12', 'Bimbingan Konseling (BK)', 'Semua Unit', 'Pengembangan Diri', 19],

                // Khusus SMA / Peminatan
                ['SMA-01', 'Biologi', 'SMA', 'Peminatan MIPA', 20],
                ['SMA-02', 'Fisika', 'SMA', 'Peminatan MIPA', 21],
                ['SMA-03', 'Kimia', 'SMA', 'Peminatan MIPA', 22],
                ['SMA-04', 'Ekonomi', 'SMA', 'Peminatan IPS', 23],
                ['SMA-05', 'Geografi', 'SMA', 'Peminatan IPS', 24],
                ['SMA-06', 'Sosiologi', 'SMA', 'Peminatan IPS', 25],
                ['SMA-07', 'Sejarah', 'SMA', 'Peminatan IPS', 26],

                // Khusus SD & PAUD
                ['SD-01', 'Tematik / Guru Kelas', 'SD', 'Umum', 27],
                ['PAUD-01', 'Pengembangan Nilai Agama & Moral', 'PAUD', 'Umum', 28],
                ['PAUD-02', 'Pengembangan Fisik Motorik & Kognitif', 'PAUD', 'Umum', 29],
                ['PAUD-03', 'Pengembangan Bahasa & Sosial Emosional', 'PAUD', 'Umum', 30],

                // Muatan Lokal
                ['MULOK-01', 'Muatan Lokal / Bahasa Daerah (Kaili)', 'Semua Unit', 'Muatan Lokal', 31]
            ];

            foreach ($defaultMapels as $dm) {
                $db->insert('master_mata_pelajaran', [
                    'kode_mapel' => $dm[0],
                    'nama_mapel' => $dm[1],
                    'unit' => $dm[2],
                    'kelompok' => $dm[3],
                    'urutan' => $dm[4],
                    'is_active' => 1
                ]);
            }
        }
    }

    public static function masterPembelajaran(): void
    {
        self::ensureMasterPembelajaranTable();
        $pageTitle = 'Referensi Pembelajaran';
        $breadcrumbs = [['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')], ['label' => 'Referensi Pembelajaran']];
        
        $db = Database::getInstance();
        $unitFilter = trim($_GET['unit'] ?? '');
        $search = trim($_GET['search'] ?? '');

        $where = "1=1";
        $params = [];

        if ($unitFilter && $unitFilter !== 'semua') {
            $where .= " AND (unit = ? OR unit = 'Semua Unit')";
            $params[] = $unitFilter;
        }

        if ($search) {
            $where .= " AND (nama_mapel LIKE ? OR kode_mapel LIKE ? OR kelompok LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $mataPelajaran = $db->findAll("SELECT * FROM master_mata_pelajaran WHERE {$where} ORDER BY urutan ASC, nama_mapel ASC", $params);
        $totalMapel = $db->find("SELECT COUNT(*) as c FROM master_mata_pelajaran")['c'] ?? 0;
        $totalAktif = $db->find("SELECT COUNT(*) as c FROM master_mata_pelajaran WHERE is_active = 1")['c'] ?? 0;

        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/master-pembelajaran.php';
        $content = ob_get_clean();
        
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeMataPelajaran(): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $namaMapel = trim($_POST['nama_mapel'] ?? '');
        if (empty($namaMapel)) {
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Nama mata pelajaran wajib diisi.');
            return;
        }

        $db = Database::getInstance();
        $db->insert('master_mata_pelajaran', [
            'kode_mapel' => trim($_POST['kode_mapel'] ?? '') ?: null,
            'nama_mapel' => $namaMapel,
            'unit' => trim($_POST['unit'] ?? 'Semua Unit'),
            'kelompok' => trim($_POST['kelompok'] ?? 'Umum'),
            'urutan' => max(0, intval($_POST['urutan'] ?? 0)),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0
        ]);

        Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), 'Mata pelajaran berhasil ditambahkan.');
    }

    public static function updateMataPelajaran(string $id): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $namaMapel = trim($_POST['nama_mapel'] ?? '');
        if (empty($namaMapel)) {
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Nama mata pelajaran wajib diisi.');
            return;
        }

        $db = Database::getInstance();
        $db->update('master_mata_pelajaran', [
            'kode_mapel' => trim($_POST['kode_mapel'] ?? '') ?: null,
            'nama_mapel' => $namaMapel,
            'unit' => trim($_POST['unit'] ?? 'Semua Unit'),
            'kelompok' => trim($_POST['kelompok'] ?? 'Umum'),
            'urutan' => max(0, intval($_POST['urutan'] ?? 0)),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ], 'id = ?', [$id]);

        Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), 'Mata pelajaran berhasil diperbarui.');
    }

    public static function toggleAktifMataPelajaran(string $id): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $mapel = $db->find("SELECT * FROM master_mata_pelajaran WHERE id = ?", [$id]);
        if ($mapel) {
            $newStatus = $mapel['is_active'] ? 0 : 1;
            $db->update('master_mata_pelajaran', ['is_active' => $newStatus], 'id = ?', [$id]);
            $msg = $newStatus ? "Mata pelajaran '{$mapel['nama_mapel']}' diaktifkan." : "Mata pelajaran '{$mapel['nama_mapel']}' dinonaktifkan.";
            Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), $msg);
        } else {
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Data tidak ditemukan.');
        }
    }

    public static function deleteMataPelajaran(string $id): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $db->delete('master_mata_pelajaran', 'id = ?', [$id]);
        Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), 'Mata pelajaran berhasil dihapus.');
    }

    public static function bulkDeleteMataPelajaran(): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $ids = $_POST['ids'] ?? [];
        if (empty($ids) || !is_array($ids)) {
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Tidak ada mata pelajaran yang dipilih.');
            return;
        }

        $cleanIds = array_filter(array_map('intval', $ids));
        if (empty($cleanIds)) {
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'ID mata pelajaran tidak valid.');
            return;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $db = Database::getInstance();
        $db->query("DELETE FROM master_mata_pelajaran WHERE id IN ($placeholders)", $cleanIds);

        Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), count($cleanIds) . ' mata pelajaran terpilih berhasil dihapus.');
    }

    public static function deleteAllMataPelajaran(): void
    {
        self::ensureMasterPembelajaranTable();
        if (!CSRF::validate()) { 
            Response::withError(url('pengaturan-sistem/master-pembelajaran'), 'Token tidak valid.');
            return;
        }

        $unitFilter = trim($_POST['unit'] ?? '');
        $db = Database::getInstance();

        if ($unitFilter && $unitFilter !== 'semua' && $unitFilter !== 'Semua Unit') {
            $db->query("DELETE FROM master_mata_pelajaran WHERE unit = ?", [$unitFilter]);
            Response::withSuccess(url('pengaturan-sistem/master-pembelajaran?unit=' . urlencode($unitFilter)), "Seluruh mata pelajaran untuk unit '{$unitFilter}' berhasil dihapus.");
        } else {
            $db->query("DELETE FROM master_mata_pelajaran");
            Response::withSuccess(url('pengaturan-sistem/master-pembelajaran'), 'Seluruh data master mata pelajaran berhasil dihapus.');
        }
    }

    /**
     * Resample and sync uploaded application icon to all standard PWA WebAPK icons
     */
    public static function syncAppIconToPwa(?string $sourceFile = null): bool
    {
        if (empty($sourceFile) || !file_exists($sourceFile)) {
            // Find active uploaded icon in settings
            $iconPath = '';
            if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
                $cand = BASE_PATH . '/' . ltrim(SYS_APP_FAVICON, '/');
                if (file_exists($cand)) $iconPath = $cand;
            }
            if (empty($iconPath) && defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
                $cand = BASE_PATH . '/' . ltrim(SYS_APP_LOGO, '/');
                if (file_exists($cand)) $iconPath = $cand;
            }
            if (empty($iconPath)) {
                $uploadDir = BASE_PATH . '/public/uploads/settings/';
                $favs = glob($uploadDir . 'favicon_*.*');
                if (!empty($favs)) $iconPath = end($favs);
                if (empty($iconPath)) {
                    $logos = glob($uploadDir . 'logo_*.*');
                    if (!empty($logos)) $iconPath = end($logos);
                }
            }
            if (empty($iconPath) || !file_exists($iconPath)) return false;
            $sourceFile = $iconPath;
        }

        $ext = strtolower(pathinfo($sourceFile, PATHINFO_EXTENSION));
        $srcImg = null;

        if ($ext === 'ico') {
            $raw = file_get_contents($sourceFile);
            $pos = strpos($raw, "\x89PNG\r\n\x1a\n");
            if ($pos !== false) {
                $srcImg = @imagecreatefromstring(substr($raw, $pos));
            }
        }

        if (!$srcImg) {
            $raw = file_get_contents($sourceFile);
            $srcImg = @imagecreatefromstring($raw);
        }

        if (!$srcImg) return false;

        $pwaDir = BASE_PATH . '/public/images/pwa/';
        if (!is_dir($pwaDir)) @mkdir($pwaDir, 0755, true);

        $makeIcon = function($size, $isMaskable, $destPath) use ($srcImg) {
            $dst = imagecreatetruecolor($size, $size);
            if ($isMaskable) {
                $bg = imagecolorallocate($dst, 255, 255, 255);
                imagefilledrectangle($dst, 0, 0, $size, $size, $bg);
                $inner = (int)($size * 0.80);
                $offset = (int)(($size - $inner) / 2);
                imagealphablending($dst, true);
                imagecopyresampled($dst, $srcImg, $offset, $offset, 0, 0, $inner, $inner, imagesx($srcImg), imagesy($srcImg));
            } else {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);
                imagealphablending($dst, true);
                imagecopyresampled($dst, $srcImg, 0, 0, 0, 0, $size, $size, imagesx($srcImg), imagesy($srcImg));
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagepng($dst, $destPath, 9);
            imagedestroy($dst);
        };

        // 1. Public directory icons
        $makeIcon(192, false, $pwaDir . 'icon-192.png');
        $makeIcon(512, false, $pwaDir . 'icon-512.png');
        $makeIcon(192, true, $pwaDir . 'icon-maskable-192.png');
        $makeIcon(512, true, $pwaDir . 'icon-maskable-512.png');
        $makeIcon(180, false, $pwaDir . 'apple-touch-icon.png');
        $makeIcon(512, false, $pwaDir . 'pwa-icon.png');

        // 2. Root directory icons for direct static Nginx access
        $makeIcon(192, false, BASE_PATH . '/icon-192.png');
        $makeIcon(512, false, BASE_PATH . '/icon-512.png');
        $makeIcon(512, false, BASE_PATH . '/pwa-icon.png');
        $makeIcon(180, false, BASE_PATH . '/apple-touch-icon.png');

        imagedestroy($srcImg);
        return true;
    }

    /**
     * Halaman Log Aktivitas Sistem
     */
    public static function logAktivitas(): void
    {
        $pageTitle = 'Log Aktivitas Sistem';
        $breadcrumbs = [
            ['label' => 'Pengaturan', 'url' => url('pengaturan-sistem')],
            ['label' => 'Log Aktivitas Sistem']
        ];
        $settings = self::getSettings();
        $db = Database::getInstance();

        // Ambil filter dari request
        $tglMulai = trim($_GET['tgl_mulai'] ?? '');
        $tglSelesai = trim($_GET['tgl_selesai'] ?? '');
        $userId = trim($_GET['user_id'] ?? '');
        $action = trim($_GET['action'] ?? '');
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)($_GET['per_page'] ?? 20);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 20;
        }

        // Build WHERE clause
        $where = ['1=1'];
        $params = [];

        if ($tglMulai !== '') {
            $where[] = "a.created_at >= ?";
            $params[] = $tglMulai . ' 00:00:00';
        }

        if ($tglSelesai !== '') {
            $where[] = "a.created_at <= ?";
            $params[] = $tglSelesai . ' 23:59:59';
        }

        if ($userId !== '') {
            $where[] = "a.user_id = ?";
            $params[] = (int)$userId;
        }

        if ($action !== '') {
            $where[] = "a.action = ?";
            $params[] = $action;
        }

        if ($search !== '') {
            $where[] = "(a.entity_type LIKE ? OR a.ip_address LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR a.action LIKE ?)";
            $searchWild = '%' . $search . '%';
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
        }

        $whereSql = implode(' AND ', $where);

        // Hitung total data terfilter
        $countRow = $db->find(
            "SELECT COUNT(*) as total 
             FROM audit_logs a 
             LEFT JOIN users u ON a.user_id = u.id 
             WHERE {$whereSql}", 
            $params
        );
        $total = (int)($countRow['total'] ?? 0);
        $totalPages = max(1, ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Ambil data log
        $logs = $db->findAll(
            "SELECT a.*, u.full_name, u.username, u.avatar,
                    (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') 
                     FROM user_roles ur 
                     JOIN roles r ON ur.role_id = r.id 
                     WHERE ur.user_id = u.id) as role_names
             FROM audit_logs a
             LEFT JOIN users u ON a.user_id = u.id
             WHERE {$whereSql}
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // Statistik ringkasan
        $stats = [
            'total_all' => 0,
            'today_all' => 0,
            'top_user'  => null,
            'last_login'=> null,
        ];
        try {
            $stats['total_all'] = (int)($db->find("SELECT COUNT(*) as cnt FROM audit_logs")['cnt'] ?? 0);
            $stats['today_all'] = (int)($db->find("SELECT COUNT(*) as cnt FROM audit_logs WHERE DATE(created_at) = CURDATE()")['cnt'] ?? 0);
            $stats['top_user'] = $db->find(
                "SELECT u.full_name, COUNT(*) as cnt 
                 FROM audit_logs a 
                 JOIN users u ON a.user_id = u.id 
                 GROUP BY a.user_id 
                 ORDER BY cnt DESC 
                 LIMIT 1"
            );
            $stats['last_login'] = $db->find(
                "SELECT a.created_at, u.full_name 
                 FROM audit_logs a 
                 LEFT JOIN users u ON a.user_id = u.id 
                 WHERE a.action = 'LOGIN' 
                 ORDER BY a.created_at DESC 
                 LIMIT 1"
            );
        } catch (Throwable $e) {}

        // List user untuk filter dropdown
        $usersList = $db->findAll("SELECT id, full_name, username FROM users ORDER BY full_name ASC");

        // List aksi untuk filter dropdown
        $actionsList = $db->findAll(
            "SELECT DISTINCT action 
             FROM audit_logs 
             WHERE action IS NOT NULL AND action != '' 
             ORDER BY action ASC"
        );

        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';
        ob_start();
        include MODULES_PATH . '/pengaturan-sistem/views/log-aktivitas.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Ekspor Log Aktivitas ke CSV
     */
    public static function exportLogAktivitas(): void
    {
        $db = Database::getInstance();

        // Ambil filter yang sama
        $tglMulai = trim($_GET['tgl_mulai'] ?? '');
        $tglSelesai = trim($_GET['tgl_selesai'] ?? '');
        $userId = trim($_GET['user_id'] ?? '');
        $action = trim($_GET['action'] ?? '');
        $search = trim($_GET['search'] ?? '');

        $where = ['1=1'];
        $params = [];

        if ($tglMulai !== '') {
            $where[] = "a.created_at >= ?";
            $params[] = $tglMulai . ' 00:00:00';
        }

        if ($tglSelesai !== '') {
            $where[] = "a.created_at <= ?";
            $params[] = $tglSelesai . ' 23:59:59';
        }

        if ($userId !== '') {
            $where[] = "a.user_id = ?";
            $params[] = (int)$userId;
        }

        if ($action !== '') {
            $where[] = "a.action = ?";
            $params[] = $action;
        }

        if ($search !== '') {
            $where[] = "(a.entity_type LIKE ? OR a.ip_address LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR a.action LIKE ?)";
            $searchWild = '%' . $search . '%';
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
            $params[] = $searchWild;
        }

        $whereSql = implode(' AND ', $where);

        $logs = $db->findAll(
            "SELECT a.*, u.full_name, u.username,
                    (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') 
                     FROM user_roles ur 
                     JOIN roles r ON ur.role_id = r.id 
                     WHERE ur.user_id = u.id) as role_names
             FROM audit_logs a
             LEFT JOIN users u ON a.user_id = u.id
             WHERE {$whereSql}
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 5000",
            $params
        );

        $headers = [
            'No',
            'Waktu',
            'Pengguna',
            'Username',
            'Role',
            'Aksi',
            'Modul / Entitas',
            'Entity ID',
            'IP Address',
            'Browser / OS',
            'User Agent Lengkap',
            'Data Baru (New Value)',
            'Data Lama (Old Value)'
        ];

        $exportRows = [];
        $no = 1;
        foreach ($logs as $log) {
            $uaInfo = AuditLog::parseUserAgent($log['user_agent'] ?? '');
            $exportRows[] = [
                $no++,
                (string)$log['created_at'],
                (string)($log['full_name'] ?: 'Sistem / Anonim'),
                (string)($log['username'] ?: '-'),
                (string)($log['role_names'] ?: '-'),
                (string)$log['action'],
                (string)($log['entity_type'] ?: '-'),
                (string)($log['entity_id'] ?: '-'),
                (string)($log['ip_address'] ?: '-'),
                (string)$uaInfo['label'],
                (string)($log['user_agent'] ?: '-'),
                (string)($log['new_value'] ?: ''),
                (string)($log['old_value'] ?: '')
            ];
        }

        ExcelHelper::exportExcel('log_aktivitas_' . date('Ymd_His') . '.xlsx', $headers, $exportRows, 'Log Aktivitas');
    }

    /**
     * Bersihkan Log Aktivitas
     */
    public static function clearLogAktivitas(): void
    {
        if (!CSRF::validate()) {
            $_SESSION['flash_error'] = 'Token keamanan tidak valid.';
            header('Location: ' . url('pengaturan-sistem/log-aktivitas'));
            exit;
        }

        $db = Database::getInstance();
        $range = $_POST['range'] ?? '30';

        try {
            $deletedCount = 0;
            if ($range === 'all') {
                $count = $db->find("SELECT COUNT(*) as cnt FROM audit_logs")['cnt'] ?? 0;
                $db->query("TRUNCATE TABLE `audit_logs`");
                $deletedCount = $count;
            } else {
                $days = max(1, (int)$range);
                $threshold = date('Y-m-d H:i:s', strtotime("-{$days} days"));
                $count = $db->find("SELECT COUNT(*) as cnt FROM audit_logs WHERE created_at < ?", [$threshold])['cnt'] ?? 0;
                $db->query("DELETE FROM `audit_logs` WHERE created_at < ?", [$threshold]);
                $deletedCount = $count;
            }

            // Catat log pembersihan audit
            AuditLog::log('DELETE', 'audit_logs', null, null, [
                'range' => $range,
                'deleted_records' => $deletedCount,
                'cleared_at' => date('Y-m-d H:i:s')
            ]);

            $_SESSION['flash_success'] = "Berhasil membersihkan {$deletedCount} catatan log aktivitas.";
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = 'Gagal membersihkan log: ' . $e->getMessage();
        }

        header('Location: ' . url('pengaturan-sistem/log-aktivitas'));
        exit;
    }
}

