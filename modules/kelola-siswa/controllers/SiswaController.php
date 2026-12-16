<?php
/**
 * Siswa Controller - Portal BIP
 * Comprehensive Student Management CRUD with 50+ Dapodik/BIP Fields
 */

class SiswaController
{
    /**
     * Halaman awal modul Kelola Siswa:
     * Langsung memuat Dashboard jika tidak ada parameter filter Data Siswa.
     */
    public static function landing(): void
    {
        $hasDataFilter = isset($_GET['jenjang'])
            || isset($_GET['kelas'])
            || isset($_GET['search'])
            || isset($_GET['page'])
            || isset($_GET['ta'])
            || isset($_GET['dapodik'])
            || isset($_GET['status'])
            || (($_GET['view'] ?? '') === 'data');

        if ($hasDataFilter) {
            self::index();
            return;
        }

        if (RBAC::hasPermission('siswa.dashboard')) {
            self::statistik();
            return;
        }

        self::index();
    }

    public static function index(): void
    {
        if (!RBAC::hasPermission('siswa.data.view')) {
            RBAC::redirectToFirstAllowedOr403([
                'siswa.dashboard'       => 'kelola-siswa/statistik',
                'siswa.foto.view'       => 'kelola-siswa/foto',
                'siswa.buku_induk.view' => 'kelola-siswa/buku-induk',
                'siswa.prestasi.view'   => 'kelola-siswa/prestasi',
                'siswa.keluar.view'     => 'kelola-siswa/keluar',
            ]);
        }

        $pageTitle = 'Data Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Data Siswa']
        ];
        
        $db = Database::getInstance();
        
        // Get Tahun Akademik
        $tahunAkademikList = $db->findAll("SELECT id, nama_tahun, is_active FROM tahun_akademik ORDER BY tanggal_mulai DESC");
        $taAktif = $db->query("SELECT id FROM tahun_akademik WHERE is_active = 1 LIMIT 1")->fetch();
        $taAktifId = $taAktif ? (int)$taAktif['id'] : 0;
        $filterTa = isset($_GET['ta']) ? (int)$_GET['ta'] : $taAktifId;

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(10, min(100, intval($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;
        
        $search = trim($_GET['search'] ?? '');
        $filterJenjang = trim($_GET['jenjang'] ?? '');
        $filterKelas = trim($_GET['kelas'] ?? '');
        $filterDapodik = trim($_GET['dapodik'] ?? '');
        $filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? intval($_GET['status']) : '';

        // RBAC Jenjang Filter
        if (Auth::isJenjangRestricted()) {
            $allowedJenjang = Auth::getAllowedJenjang();
            if ($filterJenjang === '' || !Auth::canAccessJenjang($filterJenjang)) {
                $filterJenjang = $allowedJenjang[0];
            }
        }

        $where = 'tahun_akademik_id = ?';
        $params = [$filterTa];

        if ($search !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nama LIKE ? OR nis LIKE ? OR nisn LIKE ? OR no_nik LIKE ? OR nama_ayah LIKE ? OR nama_ibu LIKE ? OR alamat LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s, $s, $s]);
        }

        if (Auth::isJenjangRestricted()) {
            $allowedJenjang = Auth::getAllowedJenjang();
            if ($filterJenjang !== '' && Auth::canAccessJenjang($filterJenjang)) {
                $where .= " AND UPPER(jenjang) = ?";
                $params[] = strtoupper($filterJenjang);
            } else {
                $inPlaceholders = implode(',', array_fill(0, count($allowedJenjang), '?'));
                $where .= " AND UPPER(jenjang) IN ({$inPlaceholders})";
                foreach ($allowedJenjang as $aj) {
                    $params[] = strtoupper($aj);
                }
            }
        } elseif ($filterJenjang !== '') {
            $where .= " AND UPPER(jenjang) = ?";
            $params[] = strtoupper($filterJenjang);
        }

        if ($filterKelas !== '') {
            $where .= " AND kelas = ?";
            $params[] = $filterKelas;
        }

        if ($filterDapodik !== '') {
            $where .= " AND dapodik = ?";
            $params[] = $filterDapodik;
        }

        if ($filterStatus !== '') {
            $where .= " AND is_active = ?";
            $params[] = $filterStatus;
        }

        $total = $db->find("SELECT COUNT(*) as total FROM siswa WHERE {$where}", $params)['total'] ?? 0;
        $siswa = $db->findAll("SELECT * FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC LIMIT {$limit} OFFSET {$offset}", $params);
        $totalPages = max(1, ceil($total / $limit));

        // Aggregate Statistics in Single Query (respects jenjang restriction)
        $statWhere = 'tahun_akademik_id = ?';
        $statParams = [$filterTa];
        $jStatCond = Auth::jenjangSqlCondition('jenjang', $statParams);
        if ($jStatCond !== '1=1') {
            $statWhere .= " AND ({$jStatCond})";
        }
        $stats = $db->find("
            SELECT 
                COUNT(1) as total_siswa,
                SUM(CASE WHEN UPPER(jenjang) = 'PAUD' OR UPPER(jenjang) = 'TK' THEN 1 ELSE 0 END) as total_paud,
                SUM(CASE WHEN UPPER(jenjang) = 'SD' THEN 1 ELSE 0 END) as total_sd,
                SUM(CASE WHEN UPPER(jenjang) = 'SMP' THEN 1 ELSE 0 END) as total_smp,
                SUM(CASE WHEN UPPER(jenjang) = 'SMA' THEN 1 ELSE 0 END) as total_sma,
                SUM(CASE WHEN jenis_kelamin = 'L' OR jenis_kelamin = 'Laki-Laki' THEN 1 ELSE 0 END) as total_laki,
                SUM(CASE WHEN jenis_kelamin = 'P' OR jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan,
                SUM(CASE WHEN dapodik = 'Sudah' THEN 1 ELSE 0 END) as total_dapodik,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as total_aktif
            FROM siswa
            WHERE {$statWhere}
        ", $statParams);

        $totalSiswa = intval($stats['total_siswa'] ?? 0);
        $totalPaud = intval($stats['total_paud'] ?? 0);
        $totalSd = intval($stats['total_sd'] ?? 0);
        $totalSmp = intval($stats['total_smp'] ?? 0);
        $totalSma = intval($stats['total_sma'] ?? 0);
        $totalLaki = intval($stats['total_laki'] ?? 0);
        $totalPerempuan = intval($stats['total_perempuan'] ?? 0);
        $totalDapodik = intval($stats['total_dapodik'] ?? 0);
        $totalAktif = intval($stats['total_aktif'] ?? 0);

        // Get distinct kelas list for filter dropdown (restricted to allowed jenjang / active filter jenjang)
        $kelasWhere = "kelas IS NOT NULL AND kelas != '' AND tahun_akademik_id = ?";
        $kelasParams = [$filterTa];
        Auth::applyJenjangFilter($kelasWhere, $kelasParams, 'jenjang', $filterJenjang);
        $kelasList = $db->findAll("SELECT DISTINCT kelas FROM siswa WHERE {$kelasWhere} ORDER BY kelas ASC", $kelasParams);

        // Get public IP for Dapodik Web Service guidance
        $publicIp = $_SESSION['dapodik_client_ip'] ?? null;
        if (!$publicIp) {
            $ctx = stream_context_create(['http' => ['timeout' => 1]]);
            $fetchedIp = @file_get_contents('https://api.ipify.org', false, $ctx);
            if ($fetchedIp && filter_var(trim($fetchedIp), FILTER_VALIDATE_IP)) {
                $publicIp = trim($fetchedIp);
                $_SESSION['dapodik_client_ip'] = $publicIp;
            } else {
                $publicIp = '36.74.113.159';
            }
        }

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function foto(): void
    {
        $pageTitle = 'Galeri Foto Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Galeri Foto']
        ];

        $db = Database::getInstance();
        $limit = 24; // Show 24 per page for a nice grid
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($page - 1) * $limit;

        $filterJenjang = $_GET['jenjang'] ?? '';
        $filterKelas = $_GET['kelas'] ?? '';
        $searchQuery = $_GET['search'] ?? '';
        $filterTa = $_SESSION['tahun_akademik_id'] ?? 1;

        $where = "is_active = 1 AND tahun_akademik_id = ?";
        $params = [$filterTa];

        Auth::applyJenjangFilter($where, $params, 'jenjang', $filterJenjang);

        if ($filterKelas !== '') {
            $where .= " AND kelas = ?";
            $params[] = $filterKelas;
        }

        if ($searchQuery !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nisn LIKE ?)";
            $params[] = "%{$searchQuery}%";
            $params[] = "%{$searchQuery}%";
        }

        $total = $db->find("SELECT COUNT(*) as total FROM siswa WHERE {$where}", $params)['total'] ?? 0;
        $siswa = $db->findAll("SELECT id, nisn, id_siswa, nama_lengkap as nama, kelas, jenjang FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nama ASC LIMIT {$limit} OFFSET {$offset}", $params);
        $totalPages = max(1, ceil($total / $limit));

        $kelasWhere = "kelas IS NOT NULL AND kelas != '' AND tahun_akademik_id = ?";
        $kelasParams = [$filterTa];
        Auth::applyJenjangFilter($kelasWhere, $kelasParams, 'jenjang', $filterJenjang);
        $kelasList = $db->findAll("SELECT DISTINCT kelas FROM siswa WHERE {$kelasWhere} ORDER BY kelas ASC", $kelasParams);

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/foto/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function create(): void
    {
        $pageTitle = 'Tambah Data Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Tambah Siswa']
        ];
        
        $db = Database::getInstance();
        $kWhere = "kelas IS NOT NULL AND kelas != ''";
        $kParams = [];
        Auth::applyJenjangFilter($kWhere, $kParams, 'jenjang');
        $kelasList = $db->findAll("SELECT DISTINCT kelas FROM siswa WHERE {$kWhere} ORDER BY kelas ASC", $kParams);
        $classesByJenjang = self::getClassesByJenjang('', Auth::getActiveJenjang());

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function store(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/create'), 'Token keamanan tidak valid.');
            return;
        }

        $namaLengkap = trim($_POST['nama_lengkap'] ?? $_POST['nama'] ?? '');
        if (empty($namaLengkap)) {
            Response::withError(url('kelola-siswa/create'), 'Nama lengkap siswa wajib diisi.');
            return;
        }

        $db = Database::getInstance();

        // Calculate age if birth date is present
        $tglLahir = !empty($_POST['tgl_lahir']) ? $_POST['tgl_lahir'] : null;
        $umur = 0;
        if (!empty($tglLahir)) {
            $birth = new DateTime($tglLahir);
            $today = new DateTime('today');
            $umur = $birth->diff($today)->y;
        }

        $idSiswa = trim($_POST['id_siswa'] ?? '');
        if (empty($idSiswa)) {
            $idSiswa = 'SISWA-' . date('Y') . sprintf('%04d', rand(1, 9999));
        }

        $jk = ($_POST['jenis_kelamin'] === 'Perempuan' || $_POST['jenis_kelamin'] === 'P') ? 'P' : 'L';
        $jenjang = strtoupper(trim($_POST['jenjang'] ?? 'SD'));

        $sql = "
            INSERT INTO siswa (
                id_siswa, nis, nisn, nama_lengkap, nama, tempat_lahir, tgl_lahir, tanggal_lahir, umur,
                jenis_kelamin, no_nik, no_kk, no_registrasi_akta, kebutuhan_khusus, anak_ke, alergi, nama_alergi,
                tinggi_badan, berat_badan, asal_sekolah, alamat_sekolah, jenjang, kelas, tahun_ajaran, semester, dapodik,
                alamat, rt, rw, dusun, kelurahan, kecamatan, kota, provinsi, kode_pos, lintang, bujur,
                tempat_tinggal, moda_transportasi, no_hp, telepon, email,
                nama_ayah, nik_ayah, tahun_lahir_ayah, pendidikan_ayah, pekerjaan_ayah, kantor_ayah, jabatan_ayah, penghasilan_ayah, kebutuhan_khusus_ayah,
                nama_ibu, nik_ibu, tahun_lahir_ibu, pendidikan_ibu, pekerjaan_ibu, kantor_ibu, jabatan_ibu, penghasilan_ibu, kebutuhan_khusus_ibu,
                is_active
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?
            )
        ";

        $params = [
            $idSiswa,
            trim($_POST['nis'] ?? ''),
            trim($_POST['nisn'] ?? ''),
            $namaLengkap,
            $namaLengkap,
            trim($_POST['tempat_lahir'] ?? ''),
            $tglLahir,
            $tglLahir,
            $umur,
            $jk,
            trim($_POST['no_nik'] ?? ''),
            trim($_POST['no_kk'] ?? ''),
            trim($_POST['no_registrasi_akta'] ?? ''),
            trim($_POST['kebutuhan_khusus'] ?? ''),
            intval($_POST['anak_ke'] ?? 1),
            trim($_POST['alergi'] ?? ''),
            trim($_POST['nama_alergi'] ?? ''),
            trim($_POST['tinggi_badan'] ?? ''),
            trim($_POST['berat_badan'] ?? ''),
            trim($_POST['asal_sekolah'] ?? ''),
            trim($_POST['alamat_sekolah'] ?? ''),
            $jenjang,
            trim($_POST['kelas'] ?? ''),
            trim($_POST['tahun_ajaran'] ?? '2026/2027'),
            trim($_POST['semester'] ?? 'Ganjil'),
            trim($_POST['dapodik'] ?? 'Belum'),
            trim($_POST['alamat'] ?? ''),
            trim($_POST['rt'] ?? ''),
            trim($_POST['rw'] ?? ''),
            trim($_POST['dusun'] ?? ''),
            trim($_POST['kelurahan'] ?? ''),
            trim($_POST['kecamatan'] ?? ''),
            trim($_POST['kota'] ?? 'Palu'),
            trim($_POST['provinsi'] ?? 'Sulawesi Tengah'),
            trim($_POST['kode_pos'] ?? ''),
            trim($_POST['lintang'] ?? ''),
            trim($_POST['bujur'] ?? ''),
            trim($_POST['tempat_tinggal'] ?? 'Bersama Orang Tua'),
            trim($_POST['moda_transportasi'] ?? 'Sepeda Motor'),
            trim($_POST['no_hp'] ?? ''),
            trim($_POST['no_hp'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['nama_ayah'] ?? ''),
            trim($_POST['nik_ayah'] ?? ''),
            trim($_POST['tahun_lahir_ayah'] ?? ''),
            trim($_POST['pendidikan_ayah'] ?? ''),
            trim($_POST['pekerjaan_ayah'] ?? ''),
            trim($_POST['kantor_ayah'] ?? ''),
            trim($_POST['jabatan_ayah'] ?? ''),
            trim($_POST['penghasilan_ayah'] ?? ''),
            trim($_POST['kebutuhan_khusus_ayah'] ?? ''),
            trim($_POST['nama_ibu'] ?? ''),
            trim($_POST['nik_ibu'] ?? ''),
            trim($_POST['tahun_lahir_ibu'] ?? ''),
            trim($_POST['pendidikan_ibu'] ?? ''),
            trim($_POST['pekerjaan_ibu'] ?? ''),
            trim($_POST['kantor_ibu'] ?? ''),
            trim($_POST['jabatan_ibu'] ?? ''),
            trim($_POST['penghasilan_ibu'] ?? ''),
            trim($_POST['kebutuhan_khusus_ibu'] ?? ''),
            isset($_POST['is_active']) ? intval($_POST['is_active']) : 1
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            Response::withSuccess(url('kelola-siswa'), "Data siswa '{$namaLengkap}' berhasil disimpan.");
        } catch (Exception $e) {
            Response::withError(url('kelola-siswa/create'), 'Gagal menyimpan data siswa: ' . $e->getMessage());
        }
    }

    public static function detail(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }

        $pageTitle = 'Profil Siswa: ' . ($siswa['nama_lengkap'] ?: $siswa['nama']);
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Profil Siswa']
        ];

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/detail.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Get grouped list of classes per jenjang (SD, SMP, SMA, PAUD)
     */
    public static function getClassesByJenjang(?string $currentKelas = null, ?string $currentJenjang = null): array
    {
        $db = Database::getInstance();

        // Ambil daftar kelas murni dari database (tabel siswa & tabel master kelas)
        $classesByJenjang = [
            'SD' => [],
            'SMP' => [],
            'SMA' => [],
            'PAUD' => [],
        ];

        // 1. Fetch distinct classes existing in `siswa` table
        try {
            $siswaClasses = $db->findAll("
                SELECT DISTINCT UPPER(TRIM(jenjang)) as j, TRIM(kelas) as k 
                FROM siswa 
                WHERE kelas IS NOT NULL AND kelas != ''
                ORDER BY kelas ASC
            ");
            if (is_array($siswaClasses)) {
                foreach ($siswaClasses as $sc) {
                    $j = $sc['j'] ?? '';
                    $k = $sc['k'] ?? '';
                    if ($j === 'TK') $j = 'PAUD';
                    if (!empty($j) && !empty($k)) {
                        if (!isset($classesByJenjang[$j])) {
                            $classesByJenjang[$j] = [];
                        }
                        if (!in_array($k, $classesByJenjang[$j])) {
                            $classesByJenjang[$j][] = $k;
                        }
                    }
                }
            }
        } catch (Exception $e) {}

        // 2. Fetch classes from `kelas` master table if available
        try {
            $masterKelas = $db->findAll("SELECT nama_kelas, tingkat FROM kelas WHERE is_active = 1 ORDER BY nama_kelas ASC");
            if (is_array($masterKelas)) {
                foreach ($masterKelas as $mk) {
                    $nama = trim($mk['nama_kelas']);
                    $tingkat = trim($mk['tingkat'] ?? '');
                    if (empty($nama)) continue;

                    $targetJenjang = 'SD';
                    if (preg_match('/^(7|8|9|VII|VIII|IX)\b/i', $nama) || in_array($tingkat, ['7', '8', '9', 'VII', 'VIII', 'IX'])) {
                        $targetJenjang = 'SMP';
                    } elseif (preg_match('/^(10|11|12|X|XI|XII)\b/i', $nama) || in_array($tingkat, ['10', '11', '12', 'X', 'XI', 'XII'])) {
                        $targetJenjang = 'SMA';
                    } elseif (preg_match('/^(PAUD|TK|KB)\b/i', $nama)) {
                        $targetJenjang = 'PAUD';
                    }

                    if (!in_array($nama, $classesByJenjang[$targetJenjang])) {
                        $classesByJenjang[$targetJenjang][] = $nama;
                    }
                }
            }
        } catch (Exception $e) {}

        // 3. Ensure student's current kelas is included in their jenjang list
        if (!empty($currentKelas) && !empty($currentJenjang)) {
            $cj = strtoupper(trim($currentJenjang));
            if ($cj === 'TK') $cj = 'PAUD';
            if (!isset($classesByJenjang[$cj])) {
                $classesByJenjang[$cj] = [];
            }
            if (!in_array($currentKelas, $classesByJenjang[$cj])) {
                array_unshift($classesByJenjang[$cj], $currentKelas);
            }
        }

        // Natural sort classes within each jenjang & respect allowed jenjang
        foreach ($classesByJenjang as $j => &$list) {
            natsort($list);
            $list = array_values($list);
        }
        unset($list);

        if (Auth::isJenjangRestricted()) {
            $classesByJenjang = array_filter($classesByJenjang, fn($k) => Auth::canAccessJenjang((string)$k), ARRAY_FILTER_USE_KEY);
        }

        return $classesByJenjang;
    }

    public static function edit(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Data Siswa: ' . ($siswa['nama_lengkap'] ?: $siswa['nama']);
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Edit Siswa']
        ];
        
        $kWhere = "kelas IS NOT NULL AND kelas != ''";
        $kParams = [];
        Auth::applyJenjangFilter($kWhere, $kParams, 'jenjang');
        $kelasList = $db->findAll("SELECT DISTINCT kelas FROM siswa WHERE {$kWhere} ORDER BY kelas ASC", $kParams);
        $classesByJenjang = self::getClassesByJenjang($siswa['kelas'] ?? '', $siswa['jenjang'] ?? 'SD');

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function update(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-siswa/edit/{$id}"), 'Token keamanan tidak valid.');
            return;
        }

        $namaLengkap = trim($_POST['nama_lengkap'] ?? $_POST['nama'] ?? '');
        if (empty($namaLengkap)) {
            Response::withError(url("kelola-siswa/edit/{$id}"), 'Nama lengkap siswa wajib diisi.');
            return;
        }

        $db = Database::getInstance();
        $tglLahir = !empty($_POST['tgl_lahir']) ? $_POST['tgl_lahir'] : null;
        $umur = 0;
        if (!empty($tglLahir)) {
            $birth = new DateTime($tglLahir);
            $today = new DateTime('today');
            $umur = $birth->diff($today)->y;
        }

        $jk = ($_POST['jenis_kelamin'] === 'Perempuan' || $_POST['jenis_kelamin'] === 'P') ? 'P' : 'L';
        $jenjang = strtoupper(trim($_POST['jenjang'] ?? 'SD'));

        $sql = "
            UPDATE siswa SET
                id_siswa = ?, nis = ?, nisn = ?, nama_lengkap = ?, nama = ?, tempat_lahir = ?, tgl_lahir = ?, tanggal_lahir = ?, umur = ?,
                jenis_kelamin = ?, no_nik = ?, no_kk = ?, no_registrasi_akta = ?, kebutuhan_khusus = ?, anak_ke = ?, alergi = ?, nama_alergi = ?,
                tinggi_badan = ?, berat_badan = ?, asal_sekolah = ?, alamat_sekolah = ?, jenjang = ?, kelas = ?, tahun_ajaran = ?, semester = ?, dapodik = ?,
                alamat = ?, rt = ?, rw = ?, dusun = ?, kelurahan = ?, kecamatan = ?, kota = ?, provinsi = ?, kode_pos = ?, lintang = ?, bujur = ?,
                tempat_tinggal = ?, moda_transportasi = ?, no_hp = ?, telepon = ?, email = ?,
                nama_ayah = ?, nik_ayah = ?, tahun_lahir_ayah = ?, pendidikan_ayah = ?, pekerjaan_ayah = ?, kantor_ayah = ?, jabatan_ayah = ?, penghasilan_ayah = ?, kebutuhan_khusus_ayah = ?,
                nama_ibu = ?, nik_ibu = ?, tahun_lahir_ibu = ?, pendidikan_ibu = ?, pekerjaan_ibu = ?, kantor_ibu = ?, jabatan_ibu = ?, penghasilan_ibu = ?, kebutuhan_khusus_ibu = ?,
                is_active = ?
            WHERE id = ?
        ";

        $params = [
            trim($_POST['id_siswa'] ?? ''),
            trim($_POST['nis'] ?? ''),
            trim($_POST['nisn'] ?? ''),
            $namaLengkap,
            $namaLengkap,
            trim($_POST['tempat_lahir'] ?? ''),
            $tglLahir,
            $tglLahir,
            $umur,
            $jk,
            trim($_POST['no_nik'] ?? ''),
            trim($_POST['no_kk'] ?? ''),
            trim($_POST['no_registrasi_akta'] ?? ''),
            trim($_POST['kebutuhan_khusus'] ?? ''),
            intval($_POST['anak_ke'] ?? 1),
            trim($_POST['alergi'] ?? ''),
            trim($_POST['nama_alergi'] ?? ''),
            trim($_POST['tinggi_badan'] ?? ''),
            trim($_POST['berat_badan'] ?? ''),
            trim($_POST['asal_sekolah'] ?? ''),
            trim($_POST['alamat_sekolah'] ?? ''),
            $jenjang,
            trim($_POST['kelas'] ?? ''),
            trim($_POST['tahun_ajaran'] ?? '2026/2027'),
            trim($_POST['semester'] ?? 'Ganjil'),
            trim($_POST['dapodik'] ?? 'Belum'),
            trim($_POST['alamat'] ?? ''),
            trim($_POST['rt'] ?? ''),
            trim($_POST['rw'] ?? ''),
            trim($_POST['dusun'] ?? ''),
            trim($_POST['kelurahan'] ?? ''),
            trim($_POST['kecamatan'] ?? ''),
            trim($_POST['kota'] ?? 'Palu'),
            trim($_POST['provinsi'] ?? 'Sulawesi Tengah'),
            trim($_POST['kode_pos'] ?? ''),
            trim($_POST['lintang'] ?? ''),
            trim($_POST['bujur'] ?? ''),
            trim($_POST['tempat_tinggal'] ?? 'Bersama Orang Tua'),
            trim($_POST['moda_transportasi'] ?? 'Sepeda Motor'),
            trim($_POST['no_hp'] ?? ''),
            trim($_POST['no_hp'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['nama_ayah'] ?? ''),
            trim($_POST['nik_ayah'] ?? ''),
            trim($_POST['tahun_lahir_ayah'] ?? ''),
            trim($_POST['pendidikan_ayah'] ?? ''),
            trim($_POST['pekerjaan_ayah'] ?? ''),
            trim($_POST['kantor_ayah'] ?? ''),
            trim($_POST['jabatan_ayah'] ?? ''),
            trim($_POST['penghasilan_ayah'] ?? ''),
            trim($_POST['kebutuhan_khusus_ayah'] ?? ''),
            trim($_POST['nama_ibu'] ?? ''),
            trim($_POST['nik_ibu'] ?? ''),
            trim($_POST['tahun_lahir_ibu'] ?? ''),
            trim($_POST['pendidikan_ibu'] ?? ''),
            trim($_POST['pekerjaan_ibu'] ?? ''),
            trim($_POST['kantor_ibu'] ?? ''),
            trim($_POST['jabatan_ibu'] ?? ''),
            trim($_POST['penghasilan_ibu'] ?? ''),
            trim($_POST['kebutuhan_khusus_ibu'] ?? ''),
            isset($_POST['is_active']) ? intval($_POST['is_active']) : 1,
            $id
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            Response::withSuccess(url("kelola-siswa/detail/{$id}"), "Data siswa '{$namaLengkap}' berhasil diperbarui.");
        } catch (Exception $e) {
            Response::withError(url("kelola-siswa/edit/{$id}"), 'Gagal memperbarui data siswa: ' . $e->getMessage());
        }
    }

    public static function delete(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/foto'), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $siswa = $db->find("SELECT nama_lengkap, nama FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }

        $nama = $siswa['nama_lengkap'] ?: $siswa['nama'];
        $db->getConnection()->prepare("DELETE FROM siswa WHERE id = ?")->execute([$id]);

        Response::withSuccess(url('kelola-siswa'), "Data siswa '{$nama}' berhasil dihapus.");
    }

    public static function cetak(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }

        include MODULES_PATH . '/kelola-siswa/views/cetak.php';
        exit;
    }

    public static function syncJurnal(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/foto'), 'Token keamanan tidak valid.');
            return;
        }

        try {
            $db = Database::getInstance();
            $pdo = $db->getConnection();

            $pdoJurnal = new PDO('mysql:host=localhost;dbname=jurnal;charset=utf8mb4', 'root', '');
            $jurnalRows = $pdoJurnal->query("SELECT * FROM tb_data_siswa")->fetchAll(PDO::FETCH_ASSOC);

            $insertStmt = $pdo->prepare("
                INSERT INTO `siswa` (
                    id_siswa, tahun_akademik_id, nis, nisn, nama_lengkap, nama, tempat_lahir, tgl_lahir, tanggal_lahir, umur,
                    jenis_kelamin, no_nik, no_kk, no_registrasi_akta, kebutuhan_khusus, anak_ke, alergi, nama_alergi,
                    tinggi_badan, berat_badan, asal_sekolah, alamat_sekolah, jenjang, kelas, tahun_ajaran, semester, dapodik,
                    alamat, rt, rw, dusun, kelurahan, kecamatan, kota, provinsi, kode_pos, lintang, bujur,
                    tempat_tinggal, moda_transportasi, no_hp, telepon, email,
                    nama_ayah, nik_ayah, tahun_lahir_ayah, pendidikan_ayah, pekerjaan_ayah, kantor_ayah, jabatan_ayah, penghasilan_ayah, kebutuhan_khusus_ayah,
                    nama_ibu, nik_ibu, tahun_lahir_ibu, pendidikan_ibu, pekerjaan_ibu, kantor_ibu, jabatan_ibu, penghasilan_ibu, kebutuhan_khusus_ibu,
                    is_active
                ) VALUES (
                    :id_siswa, :tahun_akademik_id, :nis, :nisn, :nama_lengkap, :nama, :tempat_lahir, :tgl_lahir, :tanggal_lahir, :umur,
                    :jenis_kelamin, :no_nik, :no_kk, :no_registrasi_akta, :kebutuhan_khusus, :anak_ke, :alergi, :nama_alergi,
                    :tinggi_badan, :berat_badan, :asal_sekolah, :alamat_sekolah, :jenjang, :kelas, :tahun_ajaran, :semester, :dapodik,
                    :alamat, :rt, :rw, :dusun, :kelurahan, :kecamatan, :kota, :provinsi, :kode_pos, :lintang, :bujur,
                    :tempat_tinggal, :moda_transportasi, :no_hp, :telepon, :email,
                    :nama_ayah, :nik_ayah, :tahun_lahir_ayah, :pendidikan_ayah, :pekerjaan_ayah, :kantor_ayah, :jabatan_ayah, :penghasilan_ayah, :kebutuhan_khusus_ayah,
                    :nama_ibu, :nik_ibu, :tahun_lahir_ibu, :pendidikan_ibu, :pekerjaan_ibu, :kantor_ibu, :jabatan_ibu, :penghasilan_ibu, :kebutuhan_khusus_ibu,
                    1
                ) ON DUPLICATE KEY UPDATE 
                    nama_lengkap = VALUES(nama_lengkap),
                    nama = VALUES(nama),
                    jenjang = VALUES(jenjang),
                    kelas = VALUES(kelas),
                    dapodik = VALUES(dapodik),
                    no_hp = VALUES(no_hp)
            ");

            $taId = 1; // Placeholder
            $count = 0;
            foreach ($jurnalRows as $r) {
                $jk = ($r['jenis_kelamin'] === 'Perempuan' || $r['jenis_kelamin'] === 'P') ? 'P' : 'L';
                $tgl = !empty($r['tgl_lahir']) ? $r['tgl_lahir'] : null;

                $insertStmt->execute([
                    'id_siswa' => $r['id_siswa'] ?? null,
                    'tahun_akademik_id' => $taId,
                    'nis' => $r['nis'] ?? '',
                    'nisn' => $r['nisn'] ?? '',
                    'nama_lengkap' => $r['nama_lengkap'] ?? '',
                    'nama' => $r['nama_lengkap'] ?? '',
                    'tempat_lahir' => $r['tempat_lahir'] ?? null,
                    'tgl_lahir' => $tgl,
                    'tanggal_lahir' => $tgl,
                    'umur' => (int)($r['umur'] ?? 0),
                    'jenis_kelamin' => $jk,
                    'no_nik' => $r['no_nik'] ?? null,
                    'no_kk' => $r['no_kk'] ?? null,
                    'no_registrasi_akta' => $r['no_registrasi_akta'] ?? null,
                    'kebutuhan_khusus' => $r['kebutuhan_khusus'] ?? null,
                    'anak_ke' => (int)($r['anak_ke'] ?? 1),
                    'alergi' => $r['alergi'] ?? null,
                    'nama_alergi' => $r['nama_alergi'] ?? null,
                    'tinggi_badan' => $r['tinggi_badan'] ?? null,
                    'berat_badan' => $r['berat_badan'] ?? null,
                    'asal_sekolah' => $r['asal_sekolah'] ?? null,
                    'alamat_sekolah' => $r['alamat_sekolah'] ?? null,
                    'jenjang' => !empty($r['jenjang']) ? strtoupper($r['jenjang']) : 'SD',
                    'kelas' => $r['kelas'] ?? '',
                    'tahun_ajaran' => $r['tahun_ajaran'] ?? '2025/2026',
                    'semester' => $r['semester'] ?? 'Ganjil',
                    'dapodik' => $r['dapodik'] ?? 'Belum',
                    'alamat' => $r['alamat'] ?? null,
                    'rt' => $r['rt'] ?? null,
                    'rw' => $r['rw'] ?? null,
                    'dusun' => $r['dusun'] ?? null,
                    'kelurahan' => $r['kelurahan'] ?? null,
                    'kecamatan' => $r['kecamatan'] ?? null,
                    'kota' => $r['kota'] ?? null,
                    'provinsi' => $r['provinsi'] ?? null,
                    'kode_pos' => $r['kode_pos'] ?? null,
                    'lintang' => $r['lintang'] ?? null,
                    'bujur' => $r['bujur'] ?? null,
                    'tempat_tinggal' => $r['tempat_tinggal'] ?? null,
                    'moda_transportasi' => $r['moda_transportasi'] ?? null,
                    'no_hp' => $r['no_hp'] ?? null,
                    'telepon' => $r['no_hp'] ?? null,
                    'email' => $r['email'] ?? null,
                    'nama_ayah' => $r['nama_ayah'] ?? null,
                    'nik_ayah' => $r['nik_ayah'] ?? null,
                    'tahun_lahir_ayah' => $r['tahun_lahir_ayah'] ?? null,
                    'pendidikan_ayah' => $r['pendidikan_ayah'] ?? null,
                    'pekerjaan_ayah' => $r['pekerjaan_ayah'] ?? null,
                    'kantor_ayah' => $r['kantor_ayah'] ?? null,
                    'jabatan_ayah' => $r['jabatan_ayah'] ?? null,
                    'penghasilan_ayah' => $r['penghasilan_ayah'] ?? null,
                    'kebutuhan_khusus_ayah' => $r['kebutuhan_khusus_ayah'] ?? null,
                    'nama_ibu' => $r['nama_ibu'] ?? null,
                    'nik_ibu' => $r['nik_ibu'] ?? null,
                    'tahun_lahir_ibu' => $r['tahun_lahir_ibu'] ?? null,
                    'pendidikan_ibu' => $r['pendidikan_ibu'] ?? null,
                    'pekerjaan_ibu' => $r['pekerjaan_ibu'] ?? null,
                    'kantor_ibu' => $r['kantor_ibu'] ?? null,
                    'jabatan_ibu' => $r['jabatan_ibu'] ?? null,
                    'penghasilan_ibu' => $r['penghasilan_ibu'] ?? null,
                    'kebutuhan_khusus_ibu' => $r['kebutuhan_khusus_ibu'] ?? null,
                ]);
                $count++;
            }

            Response::withSuccess(url('kelola-siswa'), "Berhasil menyinkronkan {$count} data siswa dari database Dapodik/Jurnal.");
        } catch (Exception $e) {
            Response::withError(url('kelola-siswa'), 'Gagal sinkronisasi data: ' . $e->getMessage());
        }
    }

    public static function export(): void
    {
        $db = Database::getInstance();
        $search = trim($_GET['search'] ?? '');
        $filterJenjang = trim($_GET['jenjang'] ?? '');

        $where = '1=1';
        $params = [];

        if ($search !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nis LIKE ? OR nisn LIKE ?)";
            $s = "%{$search}%";
            $params = [$s, $s, $s];
        }

        if (Auth::isJenjangRestricted()) {
            $allowedJenjang = Auth::getAllowedJenjang();
            if ($filterJenjang !== '' && Auth::canAccessJenjang($filterJenjang)) {
                $where .= " AND UPPER(jenjang) = ?";
                $params[] = strtoupper($filterJenjang);
            } else {
                $inPlaceholders = implode(',', array_fill(0, count($allowedJenjang), '?'));
                $where .= " AND UPPER(jenjang) IN ({$inPlaceholders})";
                foreach ($allowedJenjang as $aj) {
                    $params[] = strtoupper($aj);
                }
            }
        } elseif ($filterJenjang !== '') {
            $where .= " AND UPPER(jenjang) = ?";
            $params[] = strtoupper($filterJenjang);
        }

        $rows = $db->findAll("SELECT * FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC", $params);

        $headers = [
            'ID Siswa', 'NIS', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Jenjang', 'Kelas',
            'Tempat Lahir', 'Tanggal Lahir', 'Umur', 'NIK', 'No. KK', 'No. Akta', 'Kebutuhan Khusus',
            'Anak Ke', 'Alergi', 'Nama Alergi', 'Tinggi (cm)', 'Berat (kg)', 'Asal Sekolah',
            'Tahun Ajaran', 'Semester', 'Status Dapodik', 'Alamat', 'RT', 'RW', 'Dusun', 'Kelurahan',
            'Kecamatan', 'Kota/Kab', 'Provinsi', 'Kode Pos', 'No. HP/WA', 'Email',
            'Nama Ayah', 'NIK Ayah', 'Pendidikan Ayah', 'Pekerjaan Ayah', 'Penghasilan Ayah',
            'Nama Ibu', 'NIK Ibu', 'Pendidikan Ibu', 'Pekerjaan Ibu', 'Penghasilan Ibu', 'Status Aktif'
        ];

        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                (string)($r['id_siswa'] ?? ''),
                (string)($r['nis'] ?? ''),
                (string)($r['nisn'] ?? ''),
                (string)($r['nama_lengkap'] ?: $r['nama']),
                ($r['jenis_kelamin'] === 'L' || $r['jenis_kelamin'] === 'Laki-Laki') ? 'Laki-Laki' : 'Perempuan',
                (string)($r['jenjang'] ?? ''),
                (string)($r['kelas'] ?? ''),
                (string)($r['tempat_lahir'] ?? ''),
                (string)($r['tgl_lahir'] ?? ''),
                (string)($r['umur'] ?? ''),
                (string)($r['no_nik'] ?? ''),
                (string)($r['no_kk'] ?? ''),
                (string)($r['no_registrasi_akta'] ?? ''),
                (string)($r['kebutuhan_khusus'] ?? ''),
                (string)($r['anak_ke'] ?? ''),
                (string)($r['alergi'] ?? ''),
                (string)($r['nama_alergi'] ?? ''),
                (string)($r['tinggi_badan'] ?? ''),
                (string)($r['berat_badan'] ?? ''),
                (string)($r['asal_sekolah'] ?? ''),
                (string)($r['tahun_ajaran'] ?? ''),
                (string)($r['semester'] ?? ''),
                (string)($r['dapodik'] ?? ''),
                (string)($r['alamat'] ?? ''),
                (string)($r['rt'] ?? ''),
                (string)($r['rw'] ?? ''),
                (string)($r['dusun'] ?? ''),
                (string)($r['kelurahan'] ?? ''),
                (string)($r['kecamatan'] ?? ''),
                (string)($r['kota'] ?? ''),
                (string)($r['provinsi'] ?? ''),
                (string)($r['kode_pos'] ?? ''),
                (string)($r['no_hp'] ?? ''),
                (string)($r['email'] ?? ''),
                (string)($r['nama_ayah'] ?? ''),
                (string)($r['nik_ayah'] ?? ''),
                (string)($r['pendidikan_ayah'] ?? ''),
                (string)($r['pekerjaan_ayah'] ?? ''),
                (string)($r['penghasilan_ayah'] ?? ''),
                (string)($r['nama_ibu'] ?? ''),
                (string)($r['nik_ibu'] ?? ''),
                (string)($r['pendidikan_ibu'] ?? ''),
                (string)($r['pekerjaan_ibu'] ?? ''),
                (string)($r['penghasilan_ibu'] ?? ''),
                !empty($r['is_active']) ? 'Aktif' : 'Non-Aktif'
            ];
        }
        ExcelHelper::exportExcel('data_siswa_' . date('Ymd_His') . '.xlsx', $headers, $exportRows, 'Data Siswa');
    }

    public static function syncDapodikOnline(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa'), 'Token keamanan tidak valid.');
            return;
        }

        $serverUrl = trim($_POST['dapodik_url'] ?? '');
        $token = trim($_POST['dapodik_token'] ?? '');
        $npsn = trim($_POST['dapodik_npsn'] ?? '');
        $taId = intval($_POST['tahun_akademik_id'] ?? 0);

        if (empty($serverUrl) || empty($token) || empty($npsn)) {
            Response::withError(url('kelola-siswa'), 'URL Server Dapodik, Token Web Service, dan NPSN wajib diisi.');
            return;
        }

        // SSRF protection: validate server URL
        $parsedUrl = parse_url($serverUrl);
        $scheme = strtolower($parsedUrl['scheme'] ?? '');
        $host = strtolower($parsedUrl['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || empty($host)) {
            Response::withError(url('kelola-siswa'), 'URL server Dapodik tidak valid (harus diawali http:// atau https://).');
            return;
        }

        $resolvedIp = gethostbyname($host);
        if ($host === 'localhost' || $resolvedIp === '127.0.0.1' || $resolvedIp === '::1' || str_starts_with($resolvedIp, '127.') || $resolvedIp === '169.254.169.254') {
            Response::withError(url('kelola-siswa'), 'Akses ke localhost / loopback / metadata server dilarang demi keamanan.');
            return;
        }

        if ($taId <= 0) {
            $db = Database::getInstance();
            $taAktif = $db->query("SELECT id FROM tahun_akademik WHERE is_active = 1 LIMIT 1")->fetch();
            $taId = $taAktif ? (int)$taAktif['id'] : 0;
        }
        $jenjang = strtoupper(trim($_POST['jenjang'] ?? 'SD'));

        $apiUrl = rtrim($serverUrl, '/') . "/WebService/getPesertaDidik?npsn=" . urlencode($npsn);

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$token}",
            "Accept: application/json"
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            Response::withError(url('kelola-siswa'), "Gagal terhubung ke server Dapodik: {$curlError}");
            return;
        }

        $data = json_decode($response, true);
        if (!$data || (isset($data['success']) && $data['success'] === false)) {
            $msg = $data['message'] ?? 'Respon server Dapodik tidak valid atau akses ditolak.';
            if (stripos($msg, 'IP Address') !== false) {
                $clientIp = $_SESSION['dapodik_client_ip'] ?? trim(@file_get_contents('https://api.ipify.org') ?: '36.74.113.159');
                $msg = "IP Address komputer Anda ({$clientIp}) belum cocok dengan yang didaftarkan di aplikasi Dapodik. Silakan buka aplikasi Dapodik di komputer/server sekolah &rarr; Masuk menu Pengaturan &rarr; Web Service &rarr; Ubah IP Address menjadi: {$clientIp}";
            }
            Response::withError(url('kelola-siswa'), "Dapodik Error: {$msg}");
            return;
        }

        $rows = $data['rows'] ?? $data['data'] ?? [];
        if (empty($rows)) {
            Response::withError(url('kelola-siswa'), 'Tidak ada data peserta didik yang ditemukan pada respon Dapodik.');
            return;
        }

        try {
            $db = Database::getInstance();
            $pdo = $db->getConnection();

            // Pastikan kolom-kolom tabel siswa berukuran memadai untuk data Dapodik
            try {
                $hasTingkat = $pdo->query("SHOW COLUMNS FROM `siswa` LIKE 'tingkat'")->fetch();
                if (!$hasTingkat) {
                    $pdo->exec("ALTER TABLE `siswa` ADD COLUMN `tingkat` VARCHAR(50) DEFAULT NULL AFTER `kelas`");
                }
            } catch (\Exception $e) {}

            $alterQueries = [
                "ALTER TABLE `siswa` MODIFY `kelas` VARCHAR(100) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `tingkat` VARCHAR(50) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `tahun_ajaran` VARCHAR(50) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `semester` VARCHAR(50) DEFAULT 'Ganjil'",
                "ALTER TABLE `siswa` MODIFY `telepon` VARCHAR(50) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `no_hp` VARCHAR(50) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `no_registrasi_akta` VARCHAR(100) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `kebutuhan_khusus` VARCHAR(100) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `tahun_lahir_ayah` VARCHAR(10) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `tahun_lahir_ibu` VARCHAR(10) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `asal_sekolah` VARCHAR(255) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `tinggi_badan` VARCHAR(20) DEFAULT NULL",
                "ALTER TABLE `siswa` MODIFY `berat_badan` VARCHAR(20) DEFAULT NULL"
            ];
            foreach ($alterQueries as $alterSql) {
                try {
                    $pdo->exec($alterSql);
                } catch (\Exception $e) {}
            }

            $safeStr = function($val, int $len = 255) {
                if ($val === null || $val === '') return null;
                return mb_substr(trim((string)$val), 0, $len);
            };

            $pdo->beginTransaction();

            // Replace existing data for the selected jenjang and academic year
            $deleteStmt = $pdo->prepare("DELETE FROM `siswa` WHERE UPPER(jenjang) = ? AND (tahun_akademik_id = ? OR tahun_akademik_id = 0)");
            $deleteStmt->execute([$jenjang, $taId]);

            $insertStmt = $pdo->prepare("
                INSERT INTO `siswa` (
                    id_siswa, tahun_akademik_id, nis, nisn, nama_lengkap, nama, tempat_lahir, tgl_lahir, tanggal_lahir, umur,
                    jenis_kelamin, no_nik, no_kk, no_registrasi_akta, kebutuhan_khusus, anak_ke, alergi, nama_alergi,
                    tinggi_badan, berat_badan, asal_sekolah, alamat_sekolah, jenjang, kelas, tingkat, tahun_ajaran, semester, dapodik,
                    alamat, rt, rw, dusun, kelurahan, kecamatan, kota, provinsi, kode_pos, lintang, bujur,
                    tempat_tinggal, moda_transportasi, no_hp, telepon, email,
                    nama_ayah, nik_ayah, tahun_lahir_ayah, pendidikan_ayah, pekerjaan_ayah, kantor_ayah, jabatan_ayah, penghasilan_ayah, kebutuhan_khusus_ayah,
                    nama_ibu, nik_ibu, tahun_lahir_ibu, pendidikan_ibu, pekerjaan_ibu, kantor_ibu, jabatan_ibu, penghasilan_ibu, kebutuhan_khusus_ibu,
                    is_active
                ) VALUES (
                    :id_siswa, :tahun_akademik_id, :nis, :nisn, :nama_lengkap, :nama, :tempat_lahir, :tgl_lahir, :tanggal_lahir, :umur,
                    :jenis_kelamin, :no_nik, :no_kk, :no_registrasi_akta, :kebutuhan_khusus, :anak_ke, :alergi, :nama_alergi,
                    :tinggi_badan, :berat_badan, :asal_sekolah, :alamat_sekolah, :jenjang, :kelas, :tingkat, :tahun_ajaran, :semester, :dapodik,
                    :alamat, :rt, :rw, :dusun, :kelurahan, :kecamatan, :kota, :provinsi, :kode_pos, :lintang, :bujur,
                    :tempat_tinggal, :moda_transportasi, :no_hp, :telepon, :email,
                    :nama_ayah, :nik_ayah, :tahun_lahir_ayah, :pendidikan_ayah, :pekerjaan_ayah, :kantor_ayah, :jabatan_ayah, :penghasilan_ayah, :kebutuhan_khusus_ayah,
                    :nama_ibu, :nik_ibu, :tahun_lahir_ibu, :pendidikan_ibu, :pekerjaan_ibu, :kantor_ibu, :jabatan_ibu, :penghasilan_ibu, :kebutuhan_khusus_ibu,
                    1
                ) ON DUPLICATE KEY UPDATE 
                    nama_lengkap = VALUES(nama_lengkap),
                    nama = VALUES(nama),
                    jenjang = VALUES(jenjang),
                    kelas = VALUES(kelas),
                    tingkat = VALUES(tingkat),
                    dapodik = 'Sudah',
                    nisn = VALUES(nisn),
                    no_nik = VALUES(no_nik),
                    no_hp = VALUES(no_hp)
            ");

            $imported = 0;
            foreach ($rows as $r) {
                $jk = ($r['jenis_kelamin'] === 'Perempuan' || $r['jenis_kelamin'] === 'P') ? 'P' : 'L';
                $tgl = !empty($r['tanggal_lahir']) ? $r['tanggal_lahir'] : null;
                $umur = 0;
                if (!empty($tgl)) {
                    try {
                        $birth = new DateTime($tgl);
                        $today = new DateTime('today');
                        $umur = $birth->diff($today)->y;
                    } catch (\Exception $e) {
                        $umur = 0;
                    }
                }

                $nama = trim($r['nama'] ?? $r['nama_lengkap'] ?? '');
                $idSiswa = $r['peserta_didik_id'] ?? ('SISWA-' . ($r['nisn'] ?: $r['nipd'] ?: rand(100000, 999999)));

                $kelasName = trim($r['nama_rombel'] ?? $r['kelas'] ?? '');
                $tingkat = '';
                if (preg_match('/(?:kelas\s*|^)([1-9]|1[0-2]|IX|IV|V?I{0,3})\b/i', $kelasName, $matches)) {
                    $tingkat = strtoupper($matches[1]);
                } elseif (preg_match('/\b([1-9]|1[0-2])\b/', $kelasName, $matches)) {
                    $tingkat = $matches[1];
                }

                // Parse tahun lahir ayah & ibu secara aman
                $thnAyah = null;
                if (!empty($r['tahun_lahir_ayah'])) {
                    if (preg_match('/\b(19\d\d|20\d\d)\b/', (string)$r['tahun_lahir_ayah'], $m)) {
                        $thnAyah = $m[1];
                    } else {
                        $thnAyah = $safeStr($r['tahun_lahir_ayah'], 10);
                    }
                }
                $thnIbu = null;
                if (!empty($r['tahun_lahir_ibu'])) {
                    if (preg_match('/\b(19\d\d|20\d\d)\b/', (string)$r['tahun_lahir_ibu'], $m)) {
                        $thnIbu = $m[1];
                    } else {
                        $thnIbu = $safeStr($r['tahun_lahir_ibu'], 10);
                    }
                }

                $insertStmt->execute([
                    'id_siswa' => $safeStr($idSiswa, 50),
                    'tahun_akademik_id' => $taId,
                    'nis' => $safeStr($r['nipd'] ?? $r['nis'] ?? '', 20) ?? '',
                    'nisn' => $safeStr($r['nisn'] ?? '', 30) ?? '',
                    'nama_lengkap' => $safeStr($nama, 150) ?? '',
                    'nama' => $safeStr($nama, 100) ?? '',
                    'tempat_lahir' => $safeStr($r['tempat_lahir'] ?? null, 100),
                    'tgl_lahir' => $tgl,
                    'tanggal_lahir' => $tgl,
                    'umur' => $umur,
                    'jenis_kelamin' => $jk,
                    'no_nik' => $safeStr($r['nik'] ?? $r['no_nik'] ?? null, 20),
                    'no_kk' => $safeStr($r['no_kk'] ?? null, 20),
                    'no_registrasi_akta' => $safeStr($r['no_registrasi_akta'] ?? null, 100),
                    'kebutuhan_khusus' => $safeStr($r['kebutuhan_khusus'] ?? null, 100),
                    'anak_ke' => (int)($r['anak_ke'] ?? 1),
                    'alergi' => $safeStr($r['alergi'] ?? null, 50),
                    'nama_alergi' => $safeStr($r['nama_alergi'] ?? null, 100),
                    'tinggi_badan' => $safeStr($r['tinggi_badan'] ?? null, 20),
                    'berat_badan' => $safeStr($r['berat_badan'] ?? null, 20),
                    'asal_sekolah' => $safeStr($r['asal_sekolah'] ?? null, 255),
                    'alamat_sekolah' => $r['alamat_sekolah'] ?? null,
                    'jenjang' => $safeStr($jenjang, 50),
                    'kelas' => $safeStr($kelasName, 100),
                    'tingkat' => $safeStr($tingkat, 50),
                    'tahun_ajaran' => $safeStr($r['tahun_ajaran'] ?? '2026/2027', 50),
                    'semester' => $safeStr($r['semester'] ?? 'Ganjil', 50),
                    'dapodik' => 'Sudah',
                    'alamat' => $r['alamat_jalan'] ?? $r['alamat'] ?? null,
                    'rt' => $safeStr($r['rt'] ?? null, 10),
                    'rw' => $safeStr($r['rw'] ?? null, 10),
                    'dusun' => $safeStr($r['nama_dusun'] ?? $r['dusun'] ?? null, 100),
                    'kelurahan' => $safeStr($r['desa_kelurahan'] ?? $r['kelurahan'] ?? null, 100),
                    'kecamatan' => $safeStr($r['kecamatan'] ?? null, 100),
                    'kota' => $safeStr($r['kabupaten_kota'] ?? $r['kota'] ?? 'Kota Palu', 100),
                    'provinsi' => $safeStr($r['provinsi'] ?? 'Sulawesi Tengah', 100),
                    'kode_pos' => $safeStr($r['kode_pos'] ?? null, 10),
                    'lintang' => $safeStr($r['lintang'] ?? null, 50),
                    'bujur' => $safeStr($r['bujur'] ?? null, 50),
                    'tempat_tinggal' => $safeStr($r['tempat_tinggal'] ?? null, 100),
                    'moda_transportasi' => $safeStr($r['moda_transportasi'] ?? null, 100),
                    'no_hp' => $safeStr($r['nomor_telepon_seluler'] ?? $r['no_hp'] ?? null, 50),
                    'telepon' => $safeStr($r['nomor_telepon_rumah'] ?? $r['telepon'] ?? null, 50),
                    'email' => $safeStr($r['email'] ?? null, 150),
                    'nama_ayah' => $safeStr($r['nama_ayah'] ?? null, 150),
                    'nik_ayah' => $safeStr($r['nik_ayah'] ?? null, 20),
                    'tahun_lahir_ayah' => $thnAyah,
                    'pendidikan_ayah' => $safeStr($r['pendidikan_ayah'] ?? null, 100),
                    'pekerjaan_ayah' => $safeStr($r['pekerjaan_ayah'] ?? null, 100),
                    'kantor_ayah' => $safeStr($r['kantor_ayah'] ?? null, 150),
                    'jabatan_ayah' => $safeStr($r['jabatan_ayah'] ?? null, 100),
                    'penghasilan_ayah' => $safeStr($r['penghasilan_ayah'] ?? null, 50),
                    'kebutuhan_khusus_ayah' => $safeStr($r['kebutuhan_khusus_ayah'] ?? null, 50),
                    'nama_ibu' => $safeStr($r['nama_ibu_kandung'] ?? $r['nama_ibu'] ?? null, 150),
                    'nik_ibu' => $safeStr($r['nik_ibu'] ?? null, 20),
                    'tahun_lahir_ibu' => $thnIbu,
                    'pendidikan_ibu' => $safeStr($r['pendidikan_ibu'] ?? null, 100),
                    'pekerjaan_ibu' => $safeStr($r['pekerjaan_ibu'] ?? null, 100),
                    'kantor_ibu' => $safeStr($r['kantor_ibu'] ?? null, 150),
                    'jabatan_ibu' => $safeStr($r['jabatan_ibu'] ?? null, 100),
                    'penghasilan_ibu' => $safeStr($r['penghasilan_ibu'] ?? null, 50),
                    'kebutuhan_khusus_ibu' => $safeStr($r['kebutuhan_khusus_ibu'] ?? null, 50),
                ]);
                $imported++;
            }

            $pdo->commit();

            Response::withSuccess(url('kelola-siswa'), "Berhasil menarik dan menyinkronkan {$imported} data peserta didik dari Dapodik Online.");
        } catch (\Exception $e) {
            if (isset($pdo) && $pdo instanceof \PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::withError(url('kelola-siswa'), 'Gagal menyimpan data dari Dapodik: ' . $e->getMessage());
        }
    }

    // ==========================================
    // 1. DASHBOARD KESISWAAN
    // ==========================================
    public static function statistik(): void
    {
        $pageTitle = 'Dashboard';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Dashboard']
        ];

        $db = Database::getInstance();

        // General stats (respects jenjang restriction)
        $statParams = [];
        $jCond = Auth::jenjangSqlCondition('jenjang', $statParams);
        $stats = $db->find("
            SELECT 
                COUNT(1) as total_siswa,
                SUM(CASE WHEN UPPER(jenjang) = 'PAUD' OR UPPER(jenjang) = 'TK' THEN 1 ELSE 0 END) as total_paud,
                SUM(CASE WHEN UPPER(jenjang) = 'SD' THEN 1 ELSE 0 END) as total_sd,
                SUM(CASE WHEN UPPER(jenjang) = 'SMP' THEN 1 ELSE 0 END) as total_smp,
                SUM(CASE WHEN UPPER(jenjang) = 'SMA' THEN 1 ELSE 0 END) as total_sma,
                SUM(CASE WHEN jenis_kelamin = 'L' OR jenis_kelamin = 'Laki-Laki' THEN 1 ELSE 0 END) as total_laki,
                SUM(CASE WHEN jenis_kelamin = 'P' OR jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as total_perempuan,
                SUM(CASE WHEN dapodik = 'Sudah' THEN 1 ELSE 0 END) as total_dapodik,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as total_aktif
            FROM siswa
            WHERE {$jCond}
        ", $statParams);

        $totalSiswa = intval($stats['total_siswa'] ?? 0);
        $totalPaud = intval($stats['total_paud'] ?? 0);
        $totalSd = intval($stats['total_sd'] ?? 0);
        $totalSmp = intval($stats['total_smp'] ?? 0);
        $totalSma = intval($stats['total_sma'] ?? 0);
        $totalLaki = intval($stats['total_laki'] ?? 0);
        $totalPerempuan = intval($stats['total_perempuan'] ?? 0);
        $totalDapodik = intval($stats['total_dapodik'] ?? 0);
        $totalAktif = intval($stats['total_aktif'] ?? 0);

        // Prestasi Stats
        $pStatParams = [];
        $jpCond = Auth::jenjangSqlCondition('s.jenjang', $pStatParams);
        $totalPrestasi = $db->find("SELECT COUNT(*) as total FROM siswa_prestasi p JOIN siswa s ON p.siswa_id = s.id WHERE {$jpCond}", $pStatParams)['total'] ?? 0;
        
        // Siswa Keluar Stats
        $kStatParams = [];
        $jkCond = Auth::jenjangSqlCondition('s.jenjang', $kStatParams);
        $totalKeluar = $db->find("SELECT COUNT(*) as total FROM siswa_keluar k JOIN siswa s ON k.siswa_id = s.id WHERE {$jkCond}", $kStatParams)['total'] ?? 0;

        // Rekap per Kelas
        $rkParams = [];
        $rkCond = Auth::jenjangSqlCondition('jenjang', $rkParams);
        $rekapKelas = $db->findAll("
            SELECT 
                kelas,
                jenjang,
                COUNT(1) as total,
                SUM(CASE WHEN jenis_kelamin = 'L' OR jenis_kelamin = 'Laki-Laki' THEN 1 ELSE 0 END) as laki,
                SUM(CASE WHEN jenis_kelamin = 'P' OR jenis_kelamin = 'Perempuan' THEN 1 ELSE 0 END) as perempuan
            FROM siswa
            WHERE is_active = 1 AND kelas IS NOT NULL AND kelas != '' AND ({$rkCond})
            GROUP BY kelas, jenjang
            ORDER BY jenjang ASC, kelas ASC
        ", $rkParams);

        // Distribusi Rentang Umur per Unit (Per Tahun / Per 3 Bulan / Per Bulan)
        $ageParams = [];
        $ageCond = Auth::jenjangSqlCondition('jenjang', $ageParams);
        $ageRows = $db->findAll("
            SELECT
                jenjang,
                jenis_kelamin,
                COALESCE(NULLIF(tgl_lahir, '0000-00-00'), NULLIF(tanggal_lahir, '0000-00-00')) AS dob
            FROM siswa
            WHERE is_active = 1 AND ({$ageCond})
        ", $ageParams);

        $todayObj = new DateTime('today');
        $ageBucketsByUnit = [
            'PAUD' => [],
            'SD'   => [],
            'SMP'  => [],
            'SMA'  => [],
        ];
        $ageMissingByUnit = [
            'PAUD' => 0,
            'SD'   => 0,
            'SMP'  => 0,
            'SMA'  => 0,
        ];

        foreach ($ageRows as $ar) {
            $jRaw = strtoupper(trim((string)($ar['jenjang'] ?? '')));
            if ($jRaw === 'TK' || strpos($jRaw, 'PAUD') !== false) {
                $uKey = 'PAUD';
            } elseif (strpos($jRaw, 'SMA') !== false) {
                $uKey = 'SMA';
            } elseif (strpos($jRaw, 'SMP') !== false) {
                $uKey = 'SMP';
            } elseif (strpos($jRaw, 'SD') !== false) {
                $uKey = 'SD';
            } else {
                continue;
            }

            $dobStr = trim((string)($ar['dob'] ?? ''));
            if ($dobStr === '' || $dobStr === '0000-00-00') {
                $ageMissingByUnit[$uKey]++;
                continue;
            }

            try {
                $birthObj = new DateTime($dobStr);
                if ($birthObj > $todayObj) {
                    $ageMissingByUnit[$uKey]++;
                    continue;
                }
                $diff = $birthObj->diff($todayObj);
                $totalMonths = ($diff->y * 12) + $diff->m;
                if ($totalMonths < 0 || $totalMonths > 360) {
                    $ageMissingByUnit[$uKey]++;
                    continue;
                }
            } catch (Throwable $e) {
                $ageMissingByUnit[$uKey]++;
                continue;
            }

            $jkRaw = strtoupper(trim((string)($ar['jenis_kelamin'] ?? '')));
            $isFemale = ($jkRaw === 'P' || strpos($jkRaw, 'PEREMPUAN') !== false);
            if (!isset($ageBucketsByUnit[$uKey][$totalMonths])) {
                $ageBucketsByUnit[$uKey][$totalMonths] = ['L' => 0, 'P' => 0];
            }
            if ($isFemale) {
                $ageBucketsByUnit[$uKey][$totalMonths]['P']++;
            } else {
                $ageBucketsByUnit[$uKey][$totalMonths]['L']++;
            }
        }

        foreach ($ageBucketsByUnit as &$uMap) {
            ksort($uMap);
        }
        unset($uMap);

        $ageDistributionData = [
            'reference_date' => $todayObj->format('Y-m-d'),
            'buckets'        => $ageBucketsByUnit,
            'missing'        => $ageMissingByUnit,
        ];

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/statistik.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    // ==========================================
    // 2. BUKU INDUK SISWA
    // ==========================================
    public static function bukuInduk(): void
    {
        $pageTitle = 'Buku Induk Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Buku Induk']
        ];

        $db = Database::getInstance();
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(10, min(100, intval($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterJenjang = trim($_GET['jenjang'] ?? '');
        $filterKelas = trim($_GET['kelas'] ?? '');

        $where = '1=1';
        $params = [];

        if ($search !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nama LIKE ? OR nis LIKE ? OR nisn LIKE ? OR no_nik LIKE ? OR nama_ayah LIKE ? OR nama_ibu LIKE ? OR alamat LIKE ?)";
            $s = "%{$search}%";
            $params = [$s, $s, $s, $s, $s, $s, $s, $s];
        }

        Auth::applyJenjangFilter($where, $params, 'jenjang', $filterJenjang);

        if ($filterKelas !== '') {
            $where .= " AND kelas = ?";
            $params[] = $filterKelas;
        }

        $total = $db->find("SELECT COUNT(*) as total FROM siswa WHERE {$where}", $params)['total'] ?? 0;
        $siswaList = $db->findAll("SELECT * FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nis ASC, nama_lengkap ASC LIMIT {$limit} OFFSET {$offset}", $params);
        $totalPages = max(1, ceil($total / $limit));

        $kelasWhere = "kelas IS NOT NULL AND kelas != ''";
        $kelasParams = [];
        Auth::applyJenjangFilter($kelasWhere, $kelasParams, 'jenjang', $filterJenjang);
        $kelasList = $db->findAll("SELECT DISTINCT kelas FROM siswa WHERE {$kelasWhere} ORDER BY kelas ASC", $kelasParams);

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/buku_induk/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function detailBukuInduk(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/buku-induk'), 'Data siswa tidak ditemukan.');
            return;
        }

        $pageTitle = 'Lembar Buku Induk: ' . ($siswa['nama_lengkap'] ?: $siswa['nama']);
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Buku Induk', 'url' => url('kelola-siswa/buku-induk')],
            ['label' => 'Detail Lembar']
        ];

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/buku_induk/detail.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function cetakBukuInduk(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/buku-induk'), 'Data siswa tidak ditemukan.');
            return;
        }

        include MODULES_PATH . '/kelola-siswa/views/buku_induk/cetak.php';
        exit;
    }

    public static function exportBukuInduk(): void
    {
        self::export();
    }

    // ==========================================
    // 3. PRESTASI & PENGHARGAAN SISWA
    // ==========================================
    public static function prestasi(): void
    {
        $pageTitle = 'Prestasi & Penghargaan Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Prestasi Siswa']
        ];

        $db = Database::getInstance();
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(10, min(100, intval($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterTingkat = trim($_GET['tingkat'] ?? '');
        $filterBidang = trim($_GET['bidang'] ?? '');

        $where = '1=1';
        $params = [];

        Auth::applyJenjangFilter($where, $params, 's.jenjang');

        if ($search !== '') {
            $where .= " AND (p.nama_prestasi LIKE ? OR s.nama_lengkap LIKE ? OR s.nama LIKE ? OR p.penyelenggara LIKE ? OR p.guru_pendamping LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s]);
        }

        if ($filterTingkat !== '') {
            $where .= " AND p.tingkat = ?";
            $params[] = $filterTingkat;
        }

        if ($filterBidang !== '') {
            $where .= " AND p.bidang = ?";
            $params[] = $filterBidang;
        }

        $total = $db->find("
            SELECT COUNT(*) as total 
            FROM siswa_prestasi p 
            JOIN siswa s ON p.siswa_id = s.id 
            WHERE {$where}
        ", $params)['total'] ?? 0;

        $prestasiList = $db->findAll("
            SELECT p.*, s.nama_lengkap, s.nama, s.nis, s.nisn, s.jenjang, s.kelas 
            FROM siswa_prestasi p 
            JOIN siswa s ON p.siswa_id = s.id 
            WHERE {$where} 
            ORDER BY p.tanggal_peroleh DESC, p.id DESC 
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        $totalPages = max(1, ceil($total / $limit));

        // Quick KPI stats (respects jenjang restriction)
        $kpiParams = [];
        $kpiJenjangCond = Auth::jenjangSqlCondition('s.jenjang', $kpiParams);
        $kpiPrestasi = $db->find("
            SELECT
                COUNT(1) AS total_prestasi,
                SUM(CASE WHEN p.tingkat IN ('Nasional', 'Internasional') THEN 1 ELSE 0 END) AS total_nasional,
                SUM(CASE WHEN p.tingkat IN ('Provinsi', 'Kota/Kabupaten') THEN 1 ELSE 0 END) AS total_provinsi,
                COUNT(DISTINCT p.siswa_id) AS total_siswa_berprestasi
            FROM siswa_prestasi p
            JOIN siswa s ON p.siswa_id = s.id
            WHERE {$kpiJenjangCond}
        ", $kpiParams);
        $totalPrestasi = intval($kpiPrestasi['total_prestasi'] ?? 0);
        $totalNasional = intval($kpiPrestasi['total_nasional'] ?? 0);
        $totalProvinsi = intval($kpiPrestasi['total_provinsi'] ?? 0);
        $totalSiswaBerprestasi = intval($kpiPrestasi['total_siswa_berprestasi'] ?? 0);

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/prestasi/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function createPrestasi(): void
    {
        $pageTitle = 'Catat Prestasi Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Prestasi Siswa', 'url' => url('kelola-siswa/prestasi')],
            ['label' => 'Catat Prestasi']
        ];

        $db = Database::getInstance();
        $selectedSiswaId = intval($_GET['siswa_id'] ?? 0);
        $allSiswa = $db->findAll("SELECT id, nama_lengkap, nama, nis, nisn, jenjang, kelas FROM siswa WHERE is_active = 1 ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC");

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/prestasi/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storePrestasi(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/prestasi/create'), 'Token keamanan tidak valid.');
            return;
        }

        $siswaId = intval($_POST['siswa_id'] ?? 0);
        $namaPrestasi = trim($_POST['nama_prestasi'] ?? '');

        if ($siswaId <= 0 || empty($namaPrestasi)) {
            Response::withError(url('kelola-siswa/prestasi/create'), 'Pilih siswa dan masukkan nama prestasi.');
            return;
        }

        $fileSertifikat = null;
        if (!empty($_FILES['file_sertifikat']['name'])) {
            $uploadDir = PUBLIC_PATH . '/uploads/prestasi_siswa';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'prestasi_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . '/' . $fileName)) {
                    $fileSertifikat = $fileName;
                }
            }
        }

        $db = Database::getInstance();
        $sql = "
            INSERT INTO siswa_prestasi (
                siswa_id, nama_prestasi, bidang, tingkat, peringkat,
                penyelenggara, tahun, tanggal_peroleh, guru_pendamping,
                nomor_sertifikat, file_sertifikat, keterangan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $params = [
            $siswaId,
            $namaPrestasi,
            trim($_POST['bidang'] ?? 'Akademik'),
            trim($_POST['tingkat'] ?? 'Kota/Kabupaten'),
            trim($_POST['peringkat'] ?? 'Juara 1'),
            trim($_POST['penyelenggara'] ?? ''),
            trim($_POST['tahun'] ?? date('Y')),
            !empty($_POST['tanggal_peroleh']) ? $_POST['tanggal_peroleh'] : date('Y-m-d'),
            trim($_POST['guru_pendamping'] ?? ''),
            trim($_POST['nomor_sertifikat'] ?? ''),
            $fileSertifikat,
            trim($_POST['keterangan'] ?? '')
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            Response::withSuccess(url('kelola-siswa/prestasi'), 'Prestasi siswa berhasil dicatat.');
        } catch (Exception $e) {
            Response::withError(url('kelola-siswa/prestasi/create'), 'Gagal menyimpan prestasi: ' . $e->getMessage());
        }
    }

    public static function editPrestasi(int $id): void
    {
        $db = Database::getInstance();
        $prestasi = $db->find("SELECT * FROM siswa_prestasi WHERE id = ?", [$id]);
        if (!$prestasi) {
            Response::withError(url('kelola-siswa/prestasi'), 'Data prestasi tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Prestasi Siswa';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Prestasi Siswa', 'url' => url('kelola-siswa/prestasi')],
            ['label' => 'Edit Prestasi']
        ];

        $allSiswa = $db->findAll("SELECT id, nama_lengkap, nama, nis, nisn, jenjang, kelas FROM siswa ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC");

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/prestasi/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function updatePrestasi(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-siswa/prestasi/edit/{$id}"), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $prestasi = $db->find("SELECT * FROM siswa_prestasi WHERE id = ?", [$id]);
        if (!$prestasi) {
            Response::withError(url('kelola-siswa/prestasi'), 'Data prestasi tidak ditemukan.');
            return;
        }

        $siswaId = intval($_POST['siswa_id'] ?? 0);
        $namaPrestasi = trim($_POST['nama_prestasi'] ?? '');

        if ($siswaId <= 0 || empty($namaPrestasi)) {
            Response::withError(url("kelola-siswa/prestasi/edit/{$id}"), 'Pilih siswa dan masukkan nama prestasi.');
            return;
        }

        $fileSertifikat = $prestasi['file_sertifikat'];
        if (!empty($_FILES['file_sertifikat']['name'])) {
            $uploadDir = PUBLIC_PATH . '/uploads/prestasi_siswa';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'prestasi_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . '/' . $fileName)) {
                    $fileSertifikat = $fileName;
                }
            }
        }

        $sql = "
            UPDATE siswa_prestasi SET
                siswa_id = ?, nama_prestasi = ?, bidang = ?, tingkat = ?, peringkat = ?,
                penyelenggara = ?, tahun = ?, tanggal_peroleh = ?, guru_pendamping = ?,
                nomor_sertifikat = ?, file_sertifikat = ?, keterangan = ?
            WHERE id = ?
        ";

        $params = [
            $siswaId,
            $namaPrestasi,
            trim($_POST['bidang'] ?? 'Akademik'),
            trim($_POST['tingkat'] ?? 'Kota/Kabupaten'),
            trim($_POST['peringkat'] ?? 'Juara 1'),
            trim($_POST['penyelenggara'] ?? ''),
            trim($_POST['tahun'] ?? date('Y')),
            !empty($_POST['tanggal_peroleh']) ? $_POST['tanggal_peroleh'] : date('Y-m-d'),
            trim($_POST['guru_pendamping'] ?? ''),
            trim($_POST['nomor_sertifikat'] ?? ''),
            $fileSertifikat,
            trim($_POST['keterangan'] ?? ''),
            $id
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            Response::withSuccess(url('kelola-siswa/prestasi'), 'Prestasi siswa berhasil diperbarui.');
        } catch (Exception $e) {
            Response::withError(url("kelola-siswa/prestasi/edit/{$id}"), 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public static function deletePrestasi(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/prestasi'), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $db->getConnection()->prepare("DELETE FROM siswa_prestasi WHERE id = ?")->execute([$id]);
        Response::withSuccess(url('kelola-siswa/prestasi'), 'Data prestasi berhasil dihapus.');
    }

    public static function timelinePrestasiSiswa(int $siswaId): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$siswaId]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/prestasi'), 'Data siswa tidak ditemukan.');
            return;
        }

        $pageTitle = 'Prestasi Siswa: ' . ($siswa['nama_lengkap'] ?: $siswa['nama']);
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Prestasi Siswa', 'url' => url('kelola-siswa/prestasi')],
            ['label' => 'Rekap Prestasi Perorangan']
        ];

        $prestasiList = $db->findAll("SELECT * FROM siswa_prestasi WHERE siswa_id = ? ORDER BY tanggal_peroleh DESC, id DESC", [$siswaId]);

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/prestasi/detail_siswa.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    // ==========================================
    // 4. SISWA KELUAR & MUTASI
    // ==========================================
    public static function siswaKeluar(): void
    {
        $pageTitle = 'Siswa Keluar & Mutasi';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Siswa Keluar & Mutasi']
        ];

        $db = Database::getInstance();
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(10, min(100, intval($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterJenis = trim($_GET['jenis'] ?? '');

        $where = '1=1';
        $params = [];

        Auth::applyJenjangFilter($where, $params, 's.jenjang');

        if ($search !== '') {
            $where .= " AND (s.nama_lengkap LIKE ? OR s.nama LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ? OR k.sekolah_tujuan LIKE ? OR k.alasan_keluar LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s]);
        }

        if ($filterJenis !== '') {
            $where .= " AND k.jenis_keluar = ?";
            $params[] = $filterJenis;
        }

        $total = $db->find("
            SELECT COUNT(*) as total 
            FROM siswa_keluar k 
            JOIN siswa s ON k.siswa_id = s.id 
            WHERE {$where}
        ", $params)['total'] ?? 0;

        $keluarList = $db->findAll("
            SELECT k.*, s.nama_lengkap, s.nama, s.nis, s.nisn, s.jenjang, s.kelas, s.tempat_lahir, s.tgl_lahir, s.nama_ayah, s.nama_ibu, s.alamat 
            FROM siswa_keluar k 
            JOIN siswa s ON k.siswa_id = s.id 
            WHERE {$where} 
            ORDER BY k.tanggal_keluar DESC, k.id DESC 
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        $totalPages = max(1, ceil($total / $limit));

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/keluar/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function createSiswaKeluar(): void
    {
        $pageTitle = 'Proses Siswa Keluar / Mutasi';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Siswa Keluar & Mutasi', 'url' => url('kelola-siswa/keluar')],
            ['label' => 'Proses Keluar']
        ];

        $db = Database::getInstance();
        $selectedSiswaId = intval($_GET['siswa_id'] ?? 0);
        $allSiswaAktif = $db->findAll("SELECT id, nama_lengkap, nama, nis, nisn, jenjang, kelas FROM siswa WHERE is_active = 1 ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC");

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/keluar/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeSiswaKeluar(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/keluar/create'), 'Token keamanan tidak valid.');
            return;
        }

        $siswaId = intval($_POST['siswa_id'] ?? 0);
        $jenisKeluar = trim($_POST['jenis_keluar'] ?? 'Mutasi Keluar');
        $tanggalKeluar = !empty($_POST['tanggal_keluar']) ? $_POST['tanggal_keluar'] : date('Y-m-d');

        if ($siswaId <= 0) {
            Response::withError(url('kelola-siswa/keluar/create'), 'Pilih siswa yang akan diproses keluar.');
            return;
        }

        $db = Database::getInstance();
        $siswa = $db->find("SELECT * FROM siswa WHERE id = ?", [$siswaId]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/keluar/create'), 'Data siswa tidak ditemukan.');
            return;
        }

        $fileSurat = null;
        if (!empty($_FILES['file_surat']['name'])) {
            $uploadDir = PUBLIC_PATH . '/uploads/mutasi_siswa';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['file_surat']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'mutasi_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $uploadDir . '/' . $fileName)) {
                    $fileSurat = $fileName;
                }
            }
        }

        $sql = "
            INSERT INTO siswa_keluar (
                siswa_id, jenis_keluar, tanggal_keluar, tahun_ajaran,
                kelas_terakhir, alasan_keluar, sekolah_tujuan, nomor_surat,
                file_surat, catatan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $params = [
            $siswaId,
            $jenisKeluar,
            $tanggalKeluar,
            trim($_POST['tahun_ajaran'] ?? $siswa['tahun_ajaran'] ?? '2026/2027'),
            $siswa['kelas'],
            trim($_POST['alasan_keluar'] ?? ''),
            trim($_POST['sekolah_tujuan'] ?? ''),
            trim($_POST['nomor_surat'] ?? ''),
            $fileSurat,
            trim($_POST['catatan'] ?? '')
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            
            // Set siswa status to non-active and status_siswa to the selected reason
            $db->getConnection()->prepare("UPDATE siswa SET is_active = 0, status_siswa = ? WHERE id = ?")->execute([$jenisKeluar, $siswaId]);

            $nama = $siswa['nama_lengkap'] ?: $siswa['nama'];
            Response::withSuccess(url('kelola-siswa/keluar'), "Status siswa '{$nama}' berhasil diubah menjadi {$jenisKeluar}.");
        } catch (Exception $e) {
            Response::withError(url('kelola-siswa/keluar/create'), 'Gagal memproses data keluar: ' . $e->getMessage());
        }
    }

    public static function editSiswaKeluar(int $id): void
    {
        $db = Database::getInstance();
        $keluar = $db->find("
            SELECT k.*, s.nama_lengkap, s.nama, s.nis, s.nisn, s.jenjang, s.kelas 
            FROM siswa_keluar k 
            JOIN siswa s ON k.siswa_id = s.id 
            WHERE k.id = ?
        ", [$id]);

        if (!$keluar) {
            Response::withError(url('kelola-siswa/keluar'), 'Data siswa keluar tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Data Siswa Keluar / Mutasi';
        $breadcrumbs = [
            ['label' => 'Kelola Siswa', 'url' => url('kelola-siswa')],
            ['label' => 'Siswa Keluar & Mutasi', 'url' => url('kelola-siswa/keluar')],
            ['label' => 'Edit Data']
        ];

        ob_start();
        include MODULES_PATH . '/kelola-siswa/views/keluar/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function updateSiswaKeluar(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-siswa/keluar/edit/{$id}"), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $keluar = $db->find("SELECT * FROM siswa_keluar WHERE id = ?", [$id]);
        if (!$keluar) {
            Response::withError(url('kelola-siswa/keluar'), 'Data tidak ditemukan.');
            return;
        }

        $fileSurat = $keluar['file_surat'];
        if (!empty($_FILES['file_surat']['name'])) {
            $uploadDir = PUBLIC_PATH . '/uploads/mutasi_siswa';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['file_surat']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'mutasi_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $uploadDir . '/' . $fileName)) {
                    $fileSurat = $fileName;
                }
            }
        }

        $jenisKeluar = trim($_POST['jenis_keluar'] ?? 'Mutasi Keluar');
        $sql = "
            UPDATE siswa_keluar SET
                jenis_keluar = ?, tanggal_keluar = ?, tahun_ajaran = ?,
                sekolah_tujuan = ?, nomor_surat = ?, file_surat = ?,
                alasan_keluar = ?, catatan = ?
            WHERE id = ?
        ";

        $params = [
            $jenisKeluar,
            !empty($_POST['tanggal_keluar']) ? $_POST['tanggal_keluar'] : date('Y-m-d'),
            trim($_POST['tahun_ajaran'] ?? '2026/2027'),
            trim($_POST['sekolah_tujuan'] ?? ''),
            trim($_POST['nomor_surat'] ?? ''),
            $fileSurat,
            trim($_POST['alasan_keluar'] ?? ''),
            trim($_POST['catatan'] ?? ''),
            $id
        ];

        try {
            $db->getConnection()->prepare($sql)->execute($params);
            $db->getConnection()->prepare("UPDATE siswa SET status_siswa = ? WHERE id = ?")->execute([$jenisKeluar, $keluar['siswa_id']]);

            Response::withSuccess(url('kelola-siswa/keluar'), 'Data siswa keluar berhasil diperbarui.');
        } catch (Exception $e) {
            Response::withError(url("kelola-siswa/keluar/edit/{$id}"), 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public static function deleteSiswaKeluar(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/keluar'), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $db->getConnection()->prepare("DELETE FROM siswa_keluar WHERE id = ?")->execute([$id]);
        Response::withSuccess(url('kelola-siswa/keluar'), 'Catatan siswa keluar berhasil dihapus.');
    }

    public static function reaktivasiSiswa(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/keluar'), 'Token keamanan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $keluar = $db->find("SELECT * FROM siswa_keluar WHERE id = ?", [$id]);
        if (!$keluar) {
            Response::withError(url('kelola-siswa/keluar'), 'Data tidak ditemukan.');
            return;
        }

        $siswaId = $keluar['siswa_id'];
        $db->getConnection()->prepare("UPDATE siswa SET is_active = 1, status_siswa = 'Aktif' WHERE id = ?")->execute([$siswaId]);
        $db->getConnection()->prepare("DELETE FROM siswa_keluar WHERE id = ?")->execute([$id]);

        Response::withSuccess(url('kelola-siswa'), 'Siswa berhasil diaktifkan kembali ke data siswa aktif.');
    }

    public static function cetakSuratPindah(int $id): void
    {
        $db = Database::getInstance();
        $keluar = $db->find("
            SELECT k.*, s.nama_lengkap, s.nama, s.nis, s.nisn, s.jenjang, s.kelas, s.tempat_lahir, s.tgl_lahir, s.nama_ayah, s.nama_ibu, s.alamat, s.jenis_kelamin 
            FROM siswa_keluar k 
            JOIN siswa s ON k.siswa_id = s.id 
            WHERE k.id = ?
        ", [$id]);

        if (!$keluar) {
            Response::withError(url('kelola-siswa/keluar'), 'Data tidak ditemukan.');
            return;
        }

        include MODULES_PATH . '/kelola-siswa/views/keluar/cetak_surat.php';
        exit;
    }

    /**
     * Upload single photo for a student
     */
    public static function uploadFoto(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/foto'), 'Token keamanan tidak valid.');
            return;
        }

        $id = intval($_POST['siswa_id'] ?? 0);
        if ($id <= 0 || empty($_FILES['foto']['name'])) {
            Response::withError(url('kelola-siswa/foto'), 'Siswa atau file foto tidak ditemukan.');
            return;
        }

        $db = Database::getInstance();
        $siswa = $db->find("SELECT nisn, id_siswa FROM siswa WHERE id = ?", [$id]);
        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }

        $identifier = !empty($siswa['nisn']) ? $siswa['nisn'] : $siswa['id_siswa'];
        $uploadDir = BASE_PATH . '/public/uploads/siswa/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tmpPath = $_FILES['foto']['tmp_name'];
        $destPath = $uploadDir . $identifier . '.jpg';

        try {
            self::compressImage($tmpPath, $destPath, 700);
            Response::withSuccess(url('kelola-siswa/foto'), 'Foto berhasil diunggah dan dikompresi.');
        } catch (Exception $e) {
            Response::withError(url('kelola-siswa/foto'), 'Gagal mengunggah foto: ' . $e->getMessage());
        }
    }

    /**
     * Mass upload photos via ZIP
     */
    public static function uploadFotoZip(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/foto'), 'Token keamanan tidak valid.');
            return;
        }

        if (empty($_FILES['foto_zip']['name'])) {
            Response::withError(url('kelola-siswa/foto'), 'File ZIP tidak ditemukan.');
            return;
        }

        $tmpPath = $_FILES['foto_zip']['tmp_name'];
        $zip = new ZipArchive;
        
        if ($zip->open($tmpPath) === true) {
            $uploadDir = BASE_PATH . '/public/uploads/siswa/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $tempExtractDir = sys_get_temp_dir() . '/temp_zip_' . time() . '/';
            @mkdir($tempExtractDir, 0777, true);
            
            $zip->extractTo($tempExtractDir);
            $zip->close();

            $successCount = 0;
            $db = Database::getInstance();

            // Recursively find images in the extracted directory
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempExtractDir));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $ext = strtolower($file->getExtension());
                    if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $filename = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                        
                        // Cek apakah ada siswa dengan NISN = $filename atau id_siswa = $filename
                        $siswa = $db->find("SELECT id FROM siswa WHERE nisn = ? OR id_siswa = ?", [$filename, $filename]);
                        
                        if ($siswa) {
                            $destPath = $uploadDir . $filename . '.jpg';
                            try {
                                self::compressImage($file->getPathname(), $destPath, 700);
                                $successCount++;
                            } catch (Exception $e) {
                                // Skip failed compression
                            }
                        }
                    }
                }
            }

            // Cleanup temp directory
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($tempExtractDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
            rmdir($tempExtractDir);

            Response::withSuccess(url('kelola-siswa/foto'), "Berhasil mengunggah dan memproses $successCount foto.");
        } else {
            Response::withError(url('kelola-siswa/foto'), 'Gagal membuka file ZIP.');
        }
    }

    /**
     * Compress image to a max size (KB) and save as JPEG
     */
    private static function compressImage($sourcePath, $destinationPath, $maxSizeKb = 700)
    {
        $info = getimagesize($sourcePath);
        if ($info === false) {
            throw new Exception("File bukan gambar yang valid.");
        }

        $mime = $info['mime'];

        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($sourcePath);
                // Convert transparent background to white
                $bg = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagealphablending($bg, TRUE);
                imagecopy($bg, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                imagedestroy($image);
                $image = $bg;
                break;
            default:
                throw new Exception("Format gambar tidak didukung. Harap gunakan JPG atau PNG.");
        }

        if (!$image) {
            throw new Exception("Gagal memproses gambar.");
        }

        $quality = 90;
        // First attempt
        imagejpeg($image, $destinationPath, $quality);

        // Reduce quality if file is too large (maxSizeKb)
        while (filesize($destinationPath) > $maxSizeKb * 1024 && $quality > 10) {
            $quality -= 10;
            imagejpeg($image, $destinationPath, $quality);
        }

        imagedestroy($image);
    }

    /**
     * Cetak / Download Kartu Siswa PNG (Single)
     * Langsung unduh file PNG: {nisn}-{nama_siswa}.png
     */
    public static function cetakKartu(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, foto FROM siswa WHERE id = ?", [$id]);
        
        if (!$siswa) {
            Response::withError(url('kelola-siswa'), 'Data siswa tidak ditemukan.');
            return;
        }

        // Jika diminta pratinjau HTML secara eksplisit via ?view=html
        if (isset($_GET['view']) && in_array($_GET['view'], ['html', 'preview'])) {
            $siswaList = [$siswa];
            include MODULES_PATH . '/kelola-siswa/views/kartu.php';
            exit;
        }

        // Unduh langsung file PNG beresolusi tinggi: {nisn}-{nama_siswa}.png
        KartuHelper::downloadSingle($siswa);
    }

    /**
     * Cetak / Download Kartu Siswa Massal (ZIP)
     * Langsung unduh file ZIP berisi seluruh kartu PNG siswa
     */
    public static function cetakKartuMassal(): void
    {
        $db = Database::getInstance();
        $filterTa = $_SESSION['tahun_akademik_id'] ?? 1;
        $filterJenjang = $_GET['jenjang'] ?? '';
        $filterKelas = $_GET['kelas'] ?? '';
        $searchQuery = $_GET['search'] ?? '';

        $where = "is_active = 1 AND tahun_akademik_id = ?";
        $params = [$filterTa];

        if ($filterJenjang !== '') {
            $where .= " AND UPPER(jenjang) = ?";
            $params[] = strtoupper($filterJenjang);
        }
        if ($filterKelas !== '') {
            $where .= " AND kelas = ?";
            $params[] = $filterKelas;
        }
        if ($searchQuery !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nisn LIKE ?)";
            $params[] = "%{$searchQuery}%";
            $params[] = "%{$searchQuery}%";
        }

        // Batasi 500 siswa per tarikan untuk mencegah kehabisan memori server
        $siswaList = $db->findAll("SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, foto FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC LIMIT 500", $params);
        
        if (empty($siswaList)) {
            Response::withError(url('kelola-siswa/foto'), 'Tidak ada data siswa yang cocok dengan filter untuk diunduh.');
            return;
        }

        // Jika diminta pratinjau HTML secara eksplisit via ?view=html
        if (isset($_GET['view']) && in_array($_GET['view'], ['html', 'preview'])) {
            include MODULES_PATH . '/kelola-siswa/views/kartu.php';
            exit;
        }

        // Penamaan file ZIP dinamis sesuai filter
        $zipParts = ['kartu_siswa'];
        if (!empty($filterJenjang)) {
            $zipParts[] = preg_replace('/[^a-zA-Z0-9]/', '', $filterJenjang);
        }
        if (!empty($filterKelas)) {
            $zipParts[] = preg_replace('/[^a-zA-Z0-9]/', '', $filterKelas);
        }
        $zipParts[] = date('Ymd_His');
        $zipFilename = implode('_', $zipParts) . '.zip';

        // Unduh langsung file ZIP berisi file-file PNG {nisn}-{nama_siswa}.png
        KartuHelper::downloadZip($siswaList, $zipFilename);
    }

    /**
     * Resolve path file foto asli siswa pada disk
     */
    private static function resolveSiswaFotoFile(array $siswa): ?string
    {
        $candidates = [];
        $nisn = trim((string)($siswa['nisn'] ?? ''));
        $idSiswa = trim((string)($siswa['id_siswa'] ?? ''));
        $fotoCol = trim((string)($siswa['foto'] ?? ''));

        if ($nisn !== '') {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidates[] = BASE_PATH . '/public/uploads/siswa/' . $nisn . '.' . $ext;
            }
        }
        if ($idSiswa !== '' && $idSiswa !== $nisn) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidates[] = BASE_PATH . '/public/uploads/siswa/' . $idSiswa . '.' . $ext;
            }
        }
        if ($fotoCol !== '') {
            $cleanFoto = ltrim(str_replace(['..', '\\'], ['', '/'], $fotoCol), '/');
            $candidates[] = BASE_PATH . '/public/uploads/siswa/' . basename($cleanFoto);
            $candidates[] = BASE_PATH . '/public/' . $cleanFoto;
            $candidates[] = BASE_PATH . '/' . $cleanFoto;
        }

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * Download Foto Asli Siswa (Single — hanya file foto, bukan kartu)
     */
    public static function downloadFoto(int $id): void
    {
        $db = Database::getInstance();
        $siswa = $db->find("SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, foto FROM siswa WHERE id = ?", [$id]);

        if (!$siswa) {
            Response::withError(url('kelola-siswa/foto'), 'Data siswa tidak ditemukan.');
            return;
        }
        if (!empty($siswa['jenjang']) && !Auth::canAccessJenjang($siswa['jenjang'])) {
            Response::forbidden('Anda tidak memiliki akses untuk jenjang siswa ini.');
            return;
        }

        $fotoPath = self::resolveSiswaFotoFile($siswa);
        if (!$fotoPath) {
            Response::withError(url('kelola-siswa/foto'), 'Foto siswa ini belum diunggah.');
            return;
        }

        $ext = strtolower(pathinfo($fotoPath, PATHINFO_EXTENSION)) ?: 'jpg';
        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';

        $idTag = trim((string)($siswa['nisn'] ?: $siswa['id_siswa'] ?: $siswa['id']));
        $namaRaw = trim((string)($siswa['nama_lengkap'] ?: $siswa['nama'] ?: 'siswa'));
        $safeNama = trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $namaRaw), '_');
        $safeId = preg_replace('/[^a-zA-Z0-9\-]/', '', $idTag);
        $downloadName = ($safeId !== '' ? ($safeId . '_') : '') . ($safeNama !== '' ? $safeNama : 'foto_siswa') . '.' . $ext;

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($fotoPath));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($fotoPath);
        exit;
    }

    /**
     * Download Foto Asli Siswa Massal Sesuai Filter (ZIP — hanya file foto, bukan kartu)
     */
    public static function downloadFotoMassal(): void
    {
        if (!class_exists('ZipArchive')) {
            Response::withError(url('kelola-siswa/foto'), 'Ekstensi ZipArchive tidak tersedia di server.');
            return;
        }

        $db = Database::getInstance();
        $filterTa = $_SESSION['tahun_akademik_id'] ?? 1;
        $filterJenjang = trim((string)($_GET['jenjang'] ?? ''));
        $filterKelas = trim((string)($_GET['kelas'] ?? ''));
        $searchQuery = trim((string)($_GET['search'] ?? ''));

        $where = "is_active = 1 AND tahun_akademik_id = ?";
        $params = [$filterTa];
        Auth::applyJenjangFilter($where, $params, 'jenjang', $filterJenjang);

        if ($filterKelas !== '') {
            $where .= " AND kelas = ?";
            $params[] = $filterKelas;
        }
        if ($searchQuery !== '') {
            $where .= " AND (nama_lengkap LIKE ? OR nisn LIKE ?)";
            $params[] = "%{$searchQuery}%";
            $params[] = "%{$searchQuery}%";
        }

        $siswaList = $db->findAll(
            "SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, foto FROM siswa WHERE {$where} ORDER BY jenjang ASC, kelas ASC, nama_lengkap ASC LIMIT 1000",
            $params
        );

        if (empty($siswaList)) {
            Response::withError(url('kelola-siswa/foto'), 'Tidak ada data siswa yang cocok dengan filter untuk diunduh.');
            return;
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'foto_siswa_');
        if ($tmpZip === false) {
            Response::withError(url('kelola-siswa/foto'), 'Gagal menyiapkan arsip ZIP sementara.');
            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            Response::withError(url('kelola-siswa/foto'), 'Gagal membuat file ZIP foto siswa.');
            return;
        }

        $added = 0;
        $usedNames = [];
        $groupByClass = ($filterKelas === '');
        foreach ($siswaList as $s) {
            $fotoPath = self::resolveSiswaFotoFile($s);
            if (!$fotoPath) {
                continue;
            }
            $ext = strtolower(pathinfo($fotoPath, PATHINFO_EXTENSION)) ?: 'jpg';
            $idTag = preg_replace('/[^a-zA-Z0-9\-]/', '', (string)($s['nisn'] ?: $s['id_siswa'] ?: $s['id']));
            $namaRaw = trim((string)($s['nama_lengkap'] ?: $s['nama'] ?: 'siswa'));
            $safeNama = trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $namaRaw), '_');
            $baseFile = ($idTag !== '' ? ($idTag . '_') : '') . ($safeNama !== '' ? $safeNama : ('siswa_' . (int)$s['id']));

            $prefixFolder = '';
            if ($groupByClass) {
                $klsClean = trim((string)preg_replace('/[^a-zA-Z0-9_\- ]+/', '', (string)($s['kelas'] ?: 'Tanpa_Kelas')));
                $klsClean = trim(str_replace(' ', '_', $klsClean), '_') ?: 'Tanpa_Kelas';
                $prefixFolder = $klsClean . '/';
            }

            $entryName = $prefixFolder . $baseFile . '.' . $ext;
            $suffix = 2;
            while (isset($usedNames[strtolower($entryName)])) {
                $entryName = $prefixFolder . $baseFile . '_' . $suffix . '.' . $ext;
                $suffix++;
            }
            $usedNames[strtolower($entryName)] = true;

            if ($zip->addFile($fotoPath, $entryName)) {
                $added++;
            }
        }

        $zip->close();

        if ($added === 0) {
            @unlink($tmpZip);
            Response::withError(url('kelola-siswa/foto'), 'Belum ada siswa pada filter tersebut yang memiliki file foto untuk diunduh.');
            return;
        }

        $zipParts = ['foto_siswa'];
        if ($filterJenjang !== '') {
            $zipParts[] = preg_replace('/[^a-zA-Z0-9]/', '', $filterJenjang);
        }
        if ($filterKelas !== '') {
            $zipParts[] = preg_replace('/[^a-zA-Z0-9]/', '', $filterKelas);
        }
        $zipParts[] = date('Ymd_His');
        $zipFilename = implode('_', $zipParts) . '.zip';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . filesize($tmpZip));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }

    /**
     * Upload Template Kartu (PAUD, SD, SMP, SMA)
     */
    public static function uploadTemplateKartu(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-siswa/foto'), 'Token keamanan tidak valid.');
            return;
        }

        $jenjang = strtolower($_POST['jenjang'] ?? '');
        if (!in_array($jenjang, ['paud', 'sd', 'smp', 'sma'])) {
            Response::withError(url('kelola-siswa/foto'), 'Jenjang tidak valid.');
            return;
        }

        if (empty($_FILES['template']['name'])) {
            Response::withError(url('kelola-siswa/foto'), 'File template tidak ditemukan.');
            return;
        }

        $uploadDir = BASE_PATH . '/public/uploads/templates/kartu/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tmpPath = $_FILES['template']['tmp_name'];
        $destPath = $uploadDir . 'template_' . $jenjang . '.png';

        // We only allow PNG for templates to support transparency and good quality
        $info = getimagesize($tmpPath);
        if ($info === false || !in_array($info['mime'], ['image/png', 'image/jpeg'])) {
            Response::withError(url('kelola-siswa/foto'), 'Format file harus berupa PNG atau JPG.');
            return;
        }

        // Just move the uploaded file directly (overwriting if exists)
        if (move_uploaded_file($tmpPath, $destPath)) {
            Response::withSuccess(url('kelola-siswa/foto'), 'Template Kartu ' . strtoupper($jenjang) . ' berhasil diunggah.');
        } else {
            Response::withError(url('kelola-siswa/foto'), 'Gagal mengunggah template.');
        }
    }

    /**
     * Validasi Kartu Siswa (Public Endpoint)
     */
    public static function validasiKartu(string $identifier): void
    {
        $db = Database::getInstance();
        
        // Find by NISN, ID Siswa, or NIS
        $siswa = $db->find("
            SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, tingkat, tahun_ajaran, semester, dapodik, is_active, updated_at 
            FROM siswa 
            WHERE nisn = ? OR id_siswa = ? OR nis = ?
        ", [$identifier, $identifier, $identifier]);

        if (!$siswa) {
            http_response_code(404);
            $favTags = function_exists('renderFaviconTags') ? renderFaviconTags() : '';
            $cssAppUrl = function_exists('asset') ? asset('css/app.css') : '';
            echo "<!DOCTYPE html>
<html lang='id'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no'>
    <title>Kartu Tidak Valid - SIT Bina Insan</title>
    {$favTags}
    <link rel='preconnect' href='https://fonts.googleapis.com'>
    <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
    <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap' rel='stylesheet'>
    <script src='https://cdn.tailwindcss.com'></script>
    " . ($cssAppUrl ? "<link rel='stylesheet' href='{$cssAppUrl}'>" : "") . "
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 20px 20px;
        }
    </style>
</head>
<body class='min-h-screen flex items-center justify-center p-4 antialiased selection:bg-rose-100'>
    <div class='bg-white/95 backdrop-blur-md p-8 rounded-[32px] shadow-2xl max-w-sm w-full text-center border border-slate-200/80 relative overflow-hidden'>
        <div class='w-20 h-20 bg-rose-50 text-rose-500 rounded-3xl flex items-center justify-center mx-auto mb-5 border border-rose-100 shadow-inner'>
            <svg class='w-10 h-10' fill='none' viewBox='0 0 24 24' stroke='currentColor'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 18L18 6M6 6l12 12'/></svg>
        </div>
        <h2 class='text-xl font-black text-slate-900 mb-2 tracking-tight'>Kartu Tidak Terdaftar</h2>
        <p class='text-slate-500 text-xs leading-relaxed mb-6'>
            Mohon maaf, QR Code yang Anda scan tidak dapat ditemukan atau belum terdaftar di dalam sistem SIT Bina Insan Palu.
        </p>
        <div class='pt-4 border-t border-slate-100 flex items-center justify-center gap-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-widest'>
            &copy; " . date('Y') . " &bull; Divisi IT Bina Insan Palu
        </div>
    </div>
</body>
</html>";
            return;
        }

        $jenjang = strtolower($siswa['jenjang'] ?? 'sd');
        if ($jenjang === 'tk') $jenjang = 'paud';

        $identifierFoto = !empty($siswa['nisn']) ? $siswa['nisn'] : $siswa['id_siswa'];
        $fotoPath = BASE_PATH . '/public/uploads/siswa/' . $identifierFoto . '.jpg';
        $fotoUrl = file_exists($fotoPath) ? asset('uploads/siswa/' . $identifierFoto . '.jpg') : null;

        include MODULES_PATH . '/kelola-siswa/views/validasi_kartu.php';
        exit;
    }
}
