<?php
/**
 * Controller Modul Kelola Sarpras (Sarana & Prasarana)
 * Portal BIP
 */

require_once BASE_PATH . '/modules/kelola-sarpras/models/SarprasModel.php';

class SarprasController
{
    private static function view(string $viewPath, array $data = [], string $pageTitle = 'Kelola Sarpras', array $breadcrumbs = []): void
    {
        extract($data);
        $customSidebar = BASE_PATH . '/modules/kelola-sarpras/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/kelola-sarpras/views/' . $viewPath . '.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    // ΓöÇΓöÇ DASHBOARD SARPRAS ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function index(): void
    {
        if (!RBAC::hasPermission('sarpras.dashboard')) {
            RBAC::redirectToFirstAllowedOr403([
                'sarpras.aset.view'       => 'kelola-sarpras/data-aset',
                'sarpras.barang.view'     => 'kelola-sarpras/barang',
                'sarpras.label.view'      => 'kelola-sarpras/cetak-label',
                'sarpras.penyusutan.view' => 'kelola-sarpras/penyusutan',
                'sarpras.laporan.view'    => 'kelola-sarpras/laporan',
                'sarpras.peminjaman.view' => 'kelola-sarpras/peminjaman',
                'sarpras.pengajuan.view'  => 'kelola-sarpras/pengajuan',
                'sarpras.perbaikan.view'  => 'kelola-sarpras/pemeliharaan',
                'sarpras.referensi.view'  => 'kelola-sarpras/referensi',
            ]);
        }

        $stats = SarprasModel::getDashboardStats();
        $recentBarang = SarprasModel::getBarangList([], 5, 0);
        $activePinjam = SarprasModel::getPeminjamanList('Dipinjam');
        $activeMnt = SarprasModel::getPemeliharaanList('Diproses');
        if (empty($activeMnt)) {
            $activeMnt = SarprasModel::getPemeliharaanList('Menunggu');
        }

        self::view('index', [
            'stats' => $stats,
            'recentBarang' => $recentBarang,
            'activePinjam' => $activePinjam,
            'activeMnt' => $activeMnt
        ], 'Dashboard Kelola Sarpras', [
            ['label' => 'Sarana & Prasarana', 'url' => url('kelola-sarpras')],
            ['label' => 'Dashboard']
        ]);
    }

    // ΓöÇΓöÇ DAFTAR INVENTARIS BARANG ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function barangList(): void
    {
        $filters = [
            'unit' => trim($_GET['unit'] ?? ''),
            'kategori_id' => trim($_GET['kategori_id'] ?? ''),
            'ruangan_id' => trim($_GET['ruangan_id'] ?? ''),
            'kondisi' => trim($_GET['kondisi'] ?? ''),
            'status' => trim($_GET['status'] ?? ''),
            'search' => trim($_GET['search'] ?? '')
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $total = SarprasModel::getBarangCount($filters);
        $items = SarprasModel::getBarangList($filters, $limit, $offset);
        $totalPages = ceil($total / $limit);

        $kategoriList = SarprasModel::getAllKategori();
        $ruanganList = SarprasModel::getAllRuangan();
        $golonganList = SarprasModel::getAllGolongan();
        $kelompokList = SarprasModel::getAllKelompok();
        $asalAnggaranList = SarprasModel::getAllAsalAnggaran();
        $satuanList = SarprasModel::getAllSatuan();

        self::view('barang/index', [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'kategoriList' => $kategoriList,
            'ruanganList' => $ruanganList,
            'golonganList' => $golonganList,
            'kelompokList' => $kelompokList,
            'asalAnggaranList' => $asalAnggaranList,
            'satuanList' => $satuanList
        ], 'Inventaris Aset Sarpras', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Inventaris Barang']
        ]);
    }

    public static function barangCreate(): void
    {
        $kategoriList = SarprasModel::getAllKategori();
        $ruanganList = SarprasModel::getAllRuangan();
        $golonganList = SarprasModel::getAllGolongan();
        $kelompokList = SarprasModel::getAllKelompok();
        $asalAnggaranList = SarprasModel::getAllAsalAnggaran();

        self::view('barang/create', [
            'kategoriList' => $kategoriList,
            'ruanganList' => $ruanganList,
            'golonganList' => $golonganList,
            'kelompokList' => $kelompokList,
            'asalAnggaranList' => $asalAnggaranList
        ], 'Tambah Aset Sarpras Baru', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Inventaris', 'url' => url('kelola-sarpras/barang')],
            ['label' => 'Tambah Barang']
        ]);
    }

    /**
     * Process multiple photos from file upload and camera base64 capture
     */
    private static function handlePhotoUploads(array $existingPhotos = []): ?string
    {
        $uploadDir = BASE_PATH . '/public/uploads/sarpras/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $allPhotos = array_values(array_filter($existingPhotos));

        // 1. Process Base64 Captured Photos from Web Camera
        if (!empty($_POST['foto_captured'])) {
            $capturedList = is_array($_POST['foto_captured']) ? $_POST['foto_captured'] : [$_POST['foto_captured']];
            foreach ($capturedList as $dataUrl) {
                if (empty($dataUrl) || !is_string($dataUrl)) continue;
                if (strpos($dataUrl, 'data:image/') === 0 && strpos($dataUrl, ';base64,') !== false) {
                    $parts = explode(';base64,', $dataUrl, 2);
                    $mimePart = str_replace('data:image/', '', $parts[0]);
                    $ext = strtolower($mimePart);
                    if ($ext === 'jpeg') $ext = 'jpg';
                    if (!in_array($ext, ['jpg', 'png', 'webp'])) {
                        $ext = 'jpg';
                    }
                    $decoded = base64_decode($parts[1], true);
                    if ($decoded !== false && strlen($decoded) > 0) {
                        $filename = 'sarpras_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
                        if (file_put_contents($uploadDir . $filename, $decoded)) {
                            $allPhotos[] = 'uploads/sarpras/' . $filename;
                        }
                    }
                }
            }
        }

        // 2. Process File Uploads (Multiple or Single)
        if (!empty($_FILES['foto']['name'])) {
            $names = is_array($_FILES['foto']['name']) ? $_FILES['foto']['name'] : [$_FILES['foto']['name']];
            $tmpNames = is_array($_FILES['foto']['tmp_name']) ? $_FILES['foto']['tmp_name'] : [$_FILES['foto']['tmp_name']];
            $errors = is_array($_FILES['foto']['error']) ? $_FILES['foto']['error'] : [$_FILES['foto']['error']];

            for ($i = 0; $i < count($names); $i++) {
                if (empty($names[$i]) || ($errors[$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    if ($ext === 'jpeg') $ext = 'jpg';
                    $filename = 'sarpras_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
                    if (move_uploaded_file($tmpNames[$i], $uploadDir . $filename)) {
                        $allPhotos[] = 'uploads/sarpras/' . $filename;
                    }
                }
            }
        }

        if (empty($allPhotos)) {
            return null;
        }

        return json_encode(array_values(array_unique($allPhotos)));
    }

    public static function barangStore(): void
    {
        CSRF::validate();

        // Fallback jika form edit memposting ke store
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            self::barangUpdate($id);
            return;
        }

        SarprasModel::ensureSarprasSchema();

        $namaBarang = trim($_POST['nama_barang'] ?? '');
        $golonganId = (int)($_POST['golongan_id'] ?? 0);
        $kelompokId = (int)($_POST['kelompok_id'] ?? 0);
        $asalAnggaranId = (int)($_POST['asal_anggaran_id'] ?? 0);
        $kategoriId = (int)($_POST['kategori_id'] ?? 1); // fallback
        $ruanganId = !empty($_POST['ruangan_id']) ? (int)$_POST['ruangan_id'] : null;
        $autoDistribusi = isset($_POST['auto_distribusi']) ? (int)$_POST['auto_distribusi'] : ($ruanganId ? 1 : 0);
        $unit = trim($_POST['unit'] ?? 'SD');
        $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
        $satuan = trim($_POST['satuan'] ?? 'Unit');
        $kondisi = trim($_POST['kondisi'] ?? 'Baik');
        $status = trim($_POST['status'] ?? 'Tersedia');
        $merkModel = trim($_POST['merk_model'] ?? '');
        $nomorSeri = trim($_POST['nomor_seri'] ?? '');
        $tanggalPerolehan = trim($_POST['tanggal_perolehan'] ?? date('Y-m-d'));
        $masaManfaat = (int)($_POST['masa_manfaat'] ?? 0);
        $hargaRaw = $_POST['harga_perolehan'] ?? '0';
        if (preg_match('/^\d+(\.\d+)?$/', $hargaRaw)) {
            $harga = (float)$hargaRaw;
        } else {
            $harga = (float)str_replace(['.', ','], ['', '.'], $hargaRaw);
        }
        $keterangan = trim($_POST['keterangan'] ?? '');

        if (empty($namaBarang) || empty($golonganId) || empty($kelompokId) || empty($asalAnggaranId)) {
            $_SESSION['flash_error'] = 'Nama barang, Golongan, Kelompok, dan Asal Anggaran wajib diisi!';
            $fallbackUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : url('kelola-sarpras/barang/create');
            Response::redirect($fallbackUrl);
            return;
        }

        // Generate Kode Barang
        $kodeBarang = SarprasModel::generateKodeBarangCustom($golonganId, $kelompokId, $asalAnggaranId);

        // Upload foto (bisa banyak foto dari kamera atau file)
        $fotoPath = self::handlePhotoUploads([]);

        try {
            $newBarangId = SarprasModel::insertBarang([
                'kode_barang' => $kodeBarang,
                'nama_barang' => $namaBarang,
                'golongan_id' => $golonganId,
                'kelompok_id' => $kelompokId,
                'asal_anggaran_id' => $asalAnggaranId,
                'kategori_id' => $kategoriId,
                'ruangan_id' => $ruanganId,
                'unit' => $unit,
                'merk_model' => $merkModel ?: null,
                'nomor_seri' => $nomorSeri ?: null,
                'jumlah' => $jumlah,
                'satuan' => $satuan,
                'kondisi' => $kondisi,
                'status' => $status,
                'tanggal_perolehan' => $tanggalPerolehan,
                'masa_manfaat' => $masaManfaat,
                'harga_perolehan' => $harga,
                'foto' => $fotoPath,
                'keterangan' => $keterangan ?: null
            ]);

            if ($ruanganId && $autoDistribusi && $newBarangId > 0) {
                SarprasModel::insertDistribusi([
                    'ruangan_id' => $ruanganId,
                    'barang_id' => $newBarangId,
                    'jumlah' => $jumlah,
                    'kondisi' => $kondisi,
                    'keterangan' => $keterangan ?: null,
                    'tanggal_distribusi' => $tanggalPerolehan ?: date('Y-m-d')
                ]);
                $ruanganInfo = SarprasModel::getRuanganById($ruanganId);
                $namaRuangan = $ruanganInfo['nama_ruangan'] ?? 'Ruangan';
                $_SESSION['flash_success'] = "Data aset '{$namaBarang}' ({$kodeBarang}) berhasil ditambahkan ke Inventaris & otomatis terdistribusi ke {$namaRuangan}!";
            } else {
                $_SESSION['flash_success'] = "Data aset '{$namaBarang}' ({$kodeBarang}) berhasil ditambahkan!";
            }

            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : url('kelola-sarpras/barang');
            Response::redirect($redirectUrl);
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Gagal menyimpan barang: ' . $e->getMessage();
            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : url('kelola-sarpras/barang/create');
            Response::redirect($redirectUrl);
        }
    }

    public static function barangEdit(int $id): void
    {
        $barang = SarprasModel::getBarangById($id);
        if (!$barang) {
            $_SESSION['flash_error'] = 'Data barang tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/barang'));
            return;
        }

        $kategoriList = SarprasModel::getAllKategori();
        $ruanganList = SarprasModel::getAllRuangan();
        $golonganList = SarprasModel::getAllGolongan();
        $kelompokList = SarprasModel::getAllKelompok();
        $asalAnggaranList = SarprasModel::getAllAsalAnggaran();

        self::view('barang/edit', [
            'barang' => $barang,
            'kategoriList' => $kategoriList,
            'ruanganList' => $ruanganList,
            'golonganList' => $golonganList,
            'kelompokList' => $kelompokList,
            'asalAnggaranList' => $asalAnggaranList
        ], 'Edit Aset Sarpras: ' . $barang['nama_barang'], [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Inventaris', 'url' => url('kelola-sarpras/barang')],
            ['label' => 'Edit Barang']
        ]);
    }

    public static function barangUpdate(int $id): void
    {
        CSRF::validate();

        $barang = SarprasModel::getBarangById($id);
        if (!$barang) {
            $_SESSION['flash_error'] = 'Barang tidak ditemukan!';
            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : url('kelola-sarpras/barang');
            Response::redirect($redirectUrl);
            return;
        }

        $namaBarang = trim($_POST['nama_barang'] ?? ($barang['nama_barang'] ?? ''));
        $golonganId = !empty($_POST['golongan_id']) ? (int)$_POST['golongan_id'] : (int)($barang['golongan_id'] ?? 0);
        $kelompokId = !empty($_POST['kelompok_id']) ? (int)$_POST['kelompok_id'] : (int)($barang['kelompok_id'] ?? 0);
        $asalAnggaranId = !empty($_POST['asal_anggaran_id']) ? (int)$_POST['asal_anggaran_id'] : (int)($barang['asal_anggaran_id'] ?? 0);
        $kategoriId = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : (int)($barang['kategori_id'] ?? 1);
        $ruanganId = !empty($_POST['ruangan_id']) ? (int)$_POST['ruangan_id'] : (int)($barang['ruangan_id'] ?? 1);
        $unit = !empty($_POST['unit']) ? trim($_POST['unit']) : ($barang['unit'] ?? 'SD');
        $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
        $satuan = trim($_POST['satuan'] ?? 'Unit');
        $kondisi = trim($_POST['kondisi'] ?? 'Baik');
        $status = trim($_POST['status'] ?? 'Tersedia');
        $merkModel = trim($_POST['merk_model'] ?? '');
        $nomorSeri = trim($_POST['nomor_seri'] ?? '');
        $tanggalPerolehan = trim($_POST['tanggal_perolehan'] ?? date('Y-m-d'));
        $masaManfaat = (int)($_POST['masa_manfaat'] ?? 0);
        $hargaRaw = $_POST['harga_perolehan'] ?? '0';
        if (preg_match('/^\d+(\.\d+)?$/', $hargaRaw)) {
            $harga = (float)$hargaRaw;
        } else {
            $harga = (float)str_replace(['.', ','], ['', '.'], $hargaRaw);
        }
        $keterangan = trim($_POST['keterangan'] ?? '');

        // Foto yang dipertahankan
        $existing = isset($_POST['existing_foto']) && is_array($_POST['existing_foto'])
            ? $_POST['existing_foto']
            : (isset($_POST['has_photo_interaction']) ? [] : SarprasModel::getFotoList($barang['foto']));

        $fotoPath = self::handlePhotoUploads($existing);

        SarprasModel::updateBarang($id, [
            'nama_barang' => $namaBarang,
            'golongan_id' => $golonganId,
            'kelompok_id' => $kelompokId,
            'asal_anggaran_id' => $asalAnggaranId,
            'kategori_id' => $kategoriId,
            'ruangan_id' => $ruanganId,
            'unit' => $unit,
            'merk_model' => $merkModel ?: null,
            'nomor_seri' => $nomorSeri ?: null,
            'jumlah' => $jumlah,
            'satuan' => $satuan,
            'kondisi' => $kondisi,
            'status' => $status,
            'tanggal_perolehan' => $tanggalPerolehan,
            'masa_manfaat' => $masaManfaat,
            'harga_perolehan' => $harga,
            'foto' => $fotoPath,
            'keterangan' => $keterangan ?: null
        ]);

        $_SESSION['flash_success'] = "Data aset '{$namaBarang}' berhasil diperbarui!";
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : url('kelola-sarpras/barang');
        Response::redirect($redirectUrl);
    }

    public static function barangDelete(int $id): void
    {
        CSRF::validate();
        $barang = SarprasModel::getBarangById($id);
        if ($barang) {
            SarprasModel::deleteBarang($id);
            $_SESSION['flash_success'] = "Aset '{$barang['nama_barang']}' berhasil dihapus!";
        }
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/barang'));
        Response::redirect($redirectUrl);
    }

    // ΓöÇΓöÇ SIRKULASI PEMINJAMAN ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function peminjamanList(): void
    {
        $status = trim($_GET['status'] ?? '');
        $items = SarprasModel::getPeminjamanList($status ?: null);
        $barangTersedia = SarprasModel::getBarangList(['status' => 'Tersedia'], 100, 0);

        self::view('peminjaman/index', [
            'items' => $items,
            'status' => $status,
            'barangTersedia' => $barangTersedia
        ], 'Sirkulasi Peminjaman Sarpras', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Peminjaman']
        ]);
    }

    public static function peminjamanStore(): void
    {
        CSRF::validate();

        $barangId = (int)($_POST['barang_id'] ?? 0);
        $namaPeminjam = trim($_POST['nama_peminjam'] ?? '');
        $rolePeminjam = trim($_POST['role_peminjam'] ?? 'Guru');
        $kontak = trim($_POST['kontak_peminjam'] ?? '');
        $jumlah = max(1, (int)($_POST['jumlah_pinjam'] ?? 1));
        $tanggalPinjam = trim($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
        $estimasiKembali = trim($_POST['estimasi_kembali'] ?? date('Y-m-d'));
        $keperluan = trim($_POST['keperluan'] ?? '');

        if (!$barangId || empty($namaPeminjam) || empty($keperluan)) {
            $_SESSION['flash_error'] = 'Barang, nama peminjam, dan keperluan wajib diisi!';
            Response::redirect(url('kelola-sarpras/peminjaman'));
            return;
        }

        $kodePinjam = 'PINJAM-' . date('Ymd') . '-' . substr(strtoupper(uniqid()), -4);

        SarprasModel::insertPeminjaman([
            'kode_pinjam' => $kodePinjam,
            'barang_id' => $barangId,
            'nama_peminjam' => $namaPeminjam,
            'role_peminjam' => $rolePeminjam,
            'kontak_peminjam' => $kontak,
            'jumlah_pinjam' => $jumlah,
            'tanggal_pinjam' => $tanggalPinjam,
            'estimasi_kembali' => $estimasiKembali,
            'keperluan' => $keperluan,
            'kondisi_sebelum' => 'Baik',
            'status' => 'Dipinjam',
            'petugas_nama' => Auth::name()
        ]);

        $_SESSION['flash_success'] = "Peminjaman barang berhasil dicatat ({$kodePinjam})!";
        Response::redirect(url('kelola-sarpras/peminjaman'));
    }

    public static function peminjamanKembali(int $id): void
    {
        CSRF::validate();
        $kondisi = trim($_POST['kondisi_sesudah'] ?? 'Baik');
        $catatan = trim($_POST['catatan'] ?? '');

        SarprasModel::kembalikanBarang($id, $kondisi, $catatan);
        $_SESSION['flash_success'] = "Barang telah berhasil dikembalikan!";
        Response::redirect(url('kelola-sarpras/peminjaman'));
    }

    public static function peminjamanUpdate(int $id): void
    {
        CSRF::validate();
        $db = Database::getInstance();
        $status = trim($_POST['status'] ?? 'Dipinjam');
        $tanggal_pinjam = trim($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
        $estimasi_kembali = trim($_POST['estimasi_kembali'] ?? date('Y-m-d'));
        
        $pinjam = $db->query("SELECT * FROM sarpras_peminjaman WHERE id = ?", [$id])->fetch();
        if (!$pinjam) {
            $_SESSION['flash_error'] = 'Data peminjaman tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/peminjaman'));
            return;
        }
        
        if ($status === 'Dikembalikan' && $pinjam['status'] === 'Dipinjam') {
            $db->query("UPDATE sarpras_peminjaman SET status = 'Dikembalikan', tanggal_kembali = ?, tanggal_pinjam = ?, estimasi_kembali = ? WHERE id = ?", [
                date('Y-m-d H:i:s'), $tanggal_pinjam, $estimasi_kembali, $id
            ]);
            // Restore sisa
            $db->query("UPDATE sarpras_barang SET dipakai = GREATEST(dipakai - ?, 0) WHERE id = ?", [$pinjam['jumlah'], $pinjam['barang_id']]);
        } elseif ($status === 'Dipinjam' && ($pinjam['status'] === 'Dikembalikan' || $pinjam['status'] === 'Kembali')) {
            $db->query("UPDATE sarpras_peminjaman SET status = 'Dipinjam', tanggal_kembali = NULL, tanggal_pinjam = ?, estimasi_kembali = ? WHERE id = ?", [
                $tanggal_pinjam, $estimasi_kembali, $id
            ]);
            // Deduct sisa
            $db->query("UPDATE sarpras_barang SET dipakai = dipakai + ? WHERE id = ?", [$pinjam['jumlah'], $pinjam['barang_id']]);
        } else {
            $db->query("UPDATE sarpras_peminjaman SET status = ?, tanggal_pinjam = ?, estimasi_kembali = ? WHERE id = ?", [
                $status, $tanggal_pinjam, $estimasi_kembali, $id
            ]);
        }
        
        $_SESSION['flash_success'] = 'Peminjaman berhasil diperbarui!';
        Response::redirect(url('kelola-sarpras/peminjaman'));
    }

    // ΓöÇΓöÇ PEMELIHARAAN & PERBAIKAN ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function pemeliharaanList(): void
    {
        if (!RBAC::can('sarpras.perbaikan.view') && !RBAC::can('sarpras.view') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk melihat pemeliharaan sarpras.';
            Response::redirect(url('dashboard'));
            return;
        }

        $status = trim($_GET['status'] ?? '');
        $statusVerif = trim($_GET['status_verifikasi'] ?? '');
        $urgensi = trim($_GET['tingkat_urgensi'] ?? '');
        $ruanganId = (int)($_GET['ruangan_id'] ?? 0);
        $search = trim($_GET['search'] ?? '');

        $filters = [
            'status_verifikasi' => $statusVerif,
            'tingkat_urgensi'   => $urgensi,
            'ruangan_id'        => $ruanganId,
            'search'            => $search
        ];

        $items = SarprasModel::getPemeliharaanList($status ?: null, $filters);
        $stats = SarprasModel::getPemeliharaanStats();
        $barangList = SarprasModel::getBarangList([], 500, 0);
        $ruanganList = SarprasModel::getAllRuangan();

        $canVerify = RBAC::can('sarpras.perbaikan.verify') || RBAC::can('sarpras.approve') || Auth::isSuperAdmin();
        $canCreate = RBAC::can('sarpras.perbaikan.create') || RBAC::can('sarpras.create') || Auth::isSuperAdmin();
        $canDelete = RBAC::can('sarpras.perbaikan.delete') || RBAC::can('sarpras.delete') || Auth::isSuperAdmin();

        // Siapkan mapping barang per ruangan agar responsif instan
        $db = Database::getInstance();
        $barangDistribusi = $db->findAll("
            SELECT d.ruangan_id, b.id, b.kode_barang, b.nama_barang, b.merk_model, b.satuan, b.kondisi, d.jumlah as stok_ruang, 'distribusi' as asal
            FROM sarpras_distribusi d
            JOIN sarpras_barang b ON d.barang_id = b.id
            ORDER BY b.nama_barang ASC
        ");
        $barangDirect = $db->findAll("
            SELECT b.ruangan_id, b.id, b.kode_barang, b.nama_barang, b.merk_model, b.satuan, b.kondisi, b.jumlah as stok_ruang, 'barang' as asal
            FROM sarpras_barang b
            WHERE b.ruangan_id IS NOT NULL AND b.ruangan_id > 0
              AND b.id NOT IN (SELECT barang_id FROM sarpras_distribusi WHERE ruangan_id = b.ruangan_id)
            ORDER BY b.nama_barang ASC
        ");

        $barangByRuangan = [];
        foreach (array_merge($barangDistribusi, $barangDirect) as $row) {
            $rId = (int)$row['ruangan_id'];
            $barangByRuangan[$rId][] = $row;
        }

        self::view('pemeliharaan/index', [
            'items' => $items,
            'stats' => $stats,
            'status' => $status,
            'filters' => $filters,
            'barangList' => $barangList,
            'ruanganList' => $ruanganList,
            'barangByRuangan' => $barangByRuangan,
            'canVerify' => $canVerify,
            'canCreate' => $canCreate,
            'canDelete' => $canDelete
        ], 'Pemeliharaan & Perbaikan Sarpras', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Pemeliharaan & Perbaikan']
        ]);
    }

    public static function getBarangByRuanganJson(): void
    {
        $ruanganId = (int)($_GET['ruangan_id'] ?? 0);
        $items = SarprasModel::getBarangByRuangan($ruanganId);
        Response::json([
            'status' => 'success',
            'ruangan_id' => $ruanganId,
            'count' => count($items),
            'data' => $items
        ]);
    }

    public static function pemeliharaanStore(): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.perbaikan.create') && !RBAC::can('sarpras.create') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk mengajukan perbaikan.';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        $judul = trim($_POST['judul_laporan'] ?? '');
        $pelapor = trim($_POST['pelapor_nama'] ?? (Auth::name() ?: 'Pelapor'));
        $barangId = !empty($_POST['barang_id']) ? (int)$_POST['barang_id'] : null;
        $ruanganId = !empty($_POST['ruangan_id']) ? (int)$_POST['ruangan_id'] : null;
        $urgensi = trim($_POST['tingkat_urgensi'] ?? 'Sedang');
        $deskripsi = trim($_POST['deskripsi_kerusakan'] ?? '');
        $estimasiBiaya = (float)str_replace(['.', ','], ['', '.'], $_POST['estimasi_biaya'] ?? '0');

        if (empty($judul) || empty($deskripsi)) {
            $_SESSION['flash_error'] = 'Judul laporan dan rincian kerusakan wajib diisi!';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        $fotoPath = null;
        if (!empty($_FILES['foto_kerusakan']['name']) && $_FILES['foto_kerusakan']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['foto_kerusakan'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $dir = BASE_PATH . '/public/uploads/sarpras/pemeliharaan';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $filename = 'rusak_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
                    $fotoPath = 'uploads/sarpras/pemeliharaan/' . $filename;
                }
            }
        }

        $kodeMnt = 'MNT-' . date('Ymd') . '-' . substr(strtoupper(uniqid()), -4);

        SarprasModel::insertPemeliharaan([
            'kode_perbaikan'      => $kodeMnt,
            'barang_id'           => $barangId,
            'ruangan_id'          => $ruanganId,
            'judul_laporan'       => $judul,
            'pelapor_nama'        => $pelapor,
            'user_id'             => Auth::id() ?: null,
            'tanggal_lapor'       => date('Y-m-d'),
            'tingkat_urgensi'     => $urgensi,
            'deskripsi_kerusakan' => $deskripsi,
            'status'              => 'Menunggu',
            'status_verifikasi'   => 'Menunggu',
            'estimasi_biaya'      => $estimasiBiaya,
            'foto_kerusakan'      => $fotoPath
        ]);

        $_SESSION['flash_success'] = "Laporan pengaduan perbaikan berhasil diajukan ({$kodeMnt})!";
        Response::redirect(url('kelola-sarpras/pemeliharaan'));
    }

    public static function pemeliharaanVerifikasi(int $id): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.perbaikan.verify') && !RBAC::can('sarpras.approve') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses verifikasi pengajuan perbaikan.';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        $m = SarprasModel::getPemeliharaanById($id);
        if (!$m) {
            $_SESSION['flash_error'] = 'Data perbaikan tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        $statusVerif = trim($_POST['status_verifikasi'] ?? 'Disetujui');
        $statusPengerjaan = trim($_POST['status'] ?? ($statusVerif === 'Ditolak' ? 'Ditolak' : 'Diproses'));
        $catatan = trim($_POST['catatan_verifikasi'] ?? '');
        $estimasi = (float)str_replace(['.', ','], ['', '.'], $_POST['estimasi_biaya'] ?? '0');
        $teknisi = trim($_POST['teknisi_pihak'] ?? '');

        SarprasModel::verifikasiPemeliharaan($id, $statusVerif, $statusPengerjaan, $catatan, $estimasi, $teknisi);

        $_SESSION['flash_success'] = "Pengajuan perbaikan {$m['kode_perbaikan']} berhasil diverifikasi ({$statusVerif})!";
        Response::redirect(url('kelola-sarpras/pemeliharaan'));
    }

    public static function pemeliharaanUpdate(int $id): void
    {
        CSRF::validate();

        $status = trim($_POST['status'] ?? 'Diproses');
        $tindakan = trim($_POST['tindakan_perbaikan'] ?? '');
        $teknisi = trim($_POST['teknisi_pihak'] ?? '');
        $biaya = (float)str_replace(['.', ','], ['', '.'], $_POST['biaya_realisasi'] ?? '0');

        SarprasModel::updateStatusPemeliharaan($id, $status, $tindakan, $biaya, $teknisi);
        $_SESSION['flash_success'] = "Status pemeliharaan/perbaikan berhasil diperbarui!";
        Response::redirect(url('kelola-sarpras/pemeliharaan'));
    }

    public static function pemeliharaanDelete(int $id): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.perbaikan.delete') && !RBAC::can('sarpras.delete') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk menghapus tiket perbaikan.';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        SarprasModel::deletePemeliharaan($id);
        $_SESSION['flash_success'] = 'Tiket pemeliharaan/perbaikan berhasil dihapus!';
        Response::redirect(url('kelola-sarpras/pemeliharaan'));
    }

    public static function pemeliharaanCetak(int $id): void
    {
        if (!RBAC::can('sarpras.perbaikan.view') && !RBAC::can('sarpras.view') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Akses ditolak!';
            Response::redirect(url('dashboard'));
            return;
        }

        $item = SarprasModel::getPemeliharaanById($id);
        if (!$item) {
            $_SESSION['flash_error'] = 'Data perbaikan tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/pemeliharaan'));
            return;
        }

        include BASE_PATH . '/modules/kelola-sarpras/views/pemeliharaan/cetak.php';
    }

    // ── PENGAJUAN PEMBELIAN BARU ────────────────────────────────────
    public static function pengajuanList(): void
    {
        if (!RBAC::can('sarpras.pengajuan.view') && !RBAC::can('sarpras.view') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk melihat pengajuan pembelian.';
            Response::redirect(url('dashboard'));
            return;
        }

        $selectedUnit = trim($_GET['unit'] ?? '');
        if (Auth::isJenjangRestricted()) {
            if ($selectedUnit === '' || !Auth::canAccessJenjang($selectedUnit)) {
                $selectedUnit = Auth::getActiveJenjang();
            }
        }

        $filters = [
            'status'            => trim($_GET['status'] ?? ''),
            'status_verifikasi' => trim($_GET['status_verifikasi'] ?? ''),
            'unit'              => $selectedUnit,
            'kategori_id'       => trim($_GET['kategori_id'] ?? ''),
            'search'            => trim($_GET['search'] ?? '')
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $totalItems = SarprasModel::countPengajuanList($filters);
        $totalPages = (int)ceil($totalItems / $limit);
        $items = SarprasModel::getPengajuanList($filters, $limit, $offset);
        $stats = SarprasModel::getPengajuanStats();
        $kategoriList = SarprasModel::getAllKategori();
        $ruanganList = SarprasModel::getAllRuangan();

        $canVerify = RBAC::can('sarpras.pengajuan.verify') || RBAC::can('sarpras.approve') || Auth::isSuperAdmin();
        $canCreate = RBAC::can('sarpras.pengajuan.create') || RBAC::can('sarpras.create') || Auth::isSuperAdmin();
        $canDelete = RBAC::can('sarpras.pengajuan.delete') || RBAC::can('sarpras.delete') || Auth::isSuperAdmin();

        self::view('pengajuan/index', [
            'items'        => $items,
            'stats'        => $stats,
            'filters'      => $filters,
            'kategoriList' => $kategoriList,
            'ruanganList'  => $ruanganList,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'totalItems'   => $totalItems,
            'limit'        => $limit,
            'offset'       => $offset,
            'canVerify'    => $canVerify,
            'canCreate'    => $canCreate,
            'canDelete'    => $canDelete
        ], 'Pengajuan Pembelian Barang Baru', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Pengajuan Pembelian']
        ]);
    }

    public static function pengajuanStore(): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.pengajuan.create') && !RBAC::can('sarpras.create') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk membuat pengajuan pembelian.';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        $namaBarang = trim($_POST['nama_barang'] ?? '');
        $keperluan = trim($_POST['keperluan'] ?? $_POST['alasan_kebutuhan'] ?? '');
        $unit = trim($_POST['unit'] ?? 'Umum');
        $kategoriId = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : null;
        $ruanganId = !empty($_POST['ruangan_id']) ? (int)$_POST['ruangan_id'] : null;
        $spesifikasi = trim($_POST['spesifikasi'] ?? '');
        $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
        $satuan = trim($_POST['satuan'] ?? 'Unit');
        $rawHarga = preg_replace('/[^0-9]/', '', $_POST['estimasi_harga'] ?? '0');
        $estimasiHarga = (float)($rawHarga !== '' ? $rawHarga : '0');
        $totalEstimasi = $estimasiHarga * $jumlah;
        $pengaju = trim($_POST['pengaju'] ?? '');
        if (empty($pengaju)) {
            $pengaju = Auth::name() ?: 'Staff Sarpras';
        }
        $tanggal = trim($_POST['tanggal_pengajuan'] ?? date('Y-m-d'));

        if (empty($namaBarang) || empty($keperluan)) {
            $_SESSION['flash_error'] = 'Nama barang dan alasan/keperluan pengajuan wajib diisi!';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        $filePath = null;
        if (!empty($_FILES['file_pendukung']['name']) && $_FILES['file_pendukung']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file_pendukung'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'pdf', 'webp'])) {
                $dir = BASE_PATH . '/public/uploads/sarpras/pengajuan';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                $filename = 'beli_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
                    $filePath = 'uploads/sarpras/pengajuan/' . $filename;
                }
            }
        }

        $kodePengajuan = SarprasModel::generateKodePengajuan();

        SarprasModel::insertPengajuan([
            'kode_pengajuan'    => $kodePengajuan,
            'nama_barang'       => $namaBarang,
            'unit'              => $unit,
            'kategori_id'       => $kategoriId,
            'ruangan_id'        => $ruanganId,
            'user_id'           => Auth::id() ?: null,
            'spesifikasi'       => $spesifikasi,
            'jumlah'            => $jumlah,
            'satuan'            => $satuan,
            'estimasi_harga'    => $estimasiHarga,
            'total_estimasi'    => $totalEstimasi,
            'keperluan'         => $keperluan,
            'file_pendukung'    => $filePath,
            'pengaju'           => $pengaju,
            'tanggal_pengajuan' => $tanggal,
            'status'            => 'Diajukan',
            'status_verifikasi' => 'Menunggu'
        ]);

        $_SESSION['flash_success'] = "Pengajuan pembelian baru ({$kodePengajuan}) berhasil diajukan!";
        Response::redirect(url('kelola-sarpras/pengajuan'));
    }

    public static function pengajuanVerifikasi(int $id): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.pengajuan.verify') && !RBAC::can('sarpras.approve') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses verifikasi pengajuan pembelian.';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        $p = SarprasModel::getPengajuanById($id);
        if (!$p) {
            $_SESSION['flash_error'] = 'Data pengajuan tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        $action = trim($_POST['status_verifikasi'] ?? 'Disetujui'); // 'Disetujui', 'Ditolak', 'Selesai'
        $catatan = trim($_POST['catatan_verifikasi'] ?? '');
        $rawRealisasi = preg_replace('/[^0-9]/', '', $_POST['realisasi_harga'] ?? '0');
        $realisasi = (float)($rawRealisasi !== '' ? $rawRealisasi : '0');

        if ($action === 'Disetujui') {
            $statusVerif = 'Disetujui';
            $statusFinal = 'Disetujui';
        } elseif ($action === 'Ditolak') {
            $statusVerif = 'Ditolak';
            $statusFinal = 'Ditolak';
        } elseif ($action === 'Selesai') {
            $statusVerif = 'Disetujui';
            $statusFinal = 'Selesai';
        } else {
            $statusVerif = 'Menunggu';
            $statusFinal = 'Diajukan';
        }

        SarprasModel::verifikasiPengajuan($id, $statusVerif, $statusFinal, $catatan, $realisasi);

        $_SESSION['flash_success'] = "Pengajuan pembelian {$p['kode_pengajuan']} berhasil diverifikasi ({$statusFinal})!";
        Response::redirect(url('kelola-sarpras/pengajuan'));
    }

    public static function pengajuanDelete(int $id): void
    {
        CSRF::validate();

        if (!RBAC::can('sarpras.pengajuan.delete') && !RBAC::can('sarpras.delete') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Anda tidak memiliki hak akses untuk menghapus pengajuan pembelian.';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        SarprasModel::deletePengajuan($id);
        $_SESSION['flash_success'] = 'Data pengajuan pembelian berhasil dihapus!';
        Response::redirect(url('kelola-sarpras/pengajuan'));
    }

    public static function pengajuanCetak(int $id): void
    {
        if (!RBAC::can('sarpras.pengajuan.view') && !RBAC::can('sarpras.view') && !Auth::isSuperAdmin()) {
            $_SESSION['flash_error'] = 'Akses ditolak!';
            Response::redirect(url('dashboard'));
            return;
        }

        $item = SarprasModel::getPengajuanById($id);
        if (!$item) {
            $_SESSION['flash_error'] = 'Data pengajuan tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/pengajuan'));
            return;
        }

        include BASE_PATH . '/modules/kelola-sarpras/views/pengajuan/cetak.php';
    }

    // ΓöÇΓöÇ MASTER RUANGAN ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function ruanganList(): void
    {
        $items = SarprasModel::getAllRuangan();
        $bangunanList = SarprasModel::getBangunanList();
        $pegawaiList = SarprasModel::getPegawaiList();
        $kelasListByUnit = SarprasModel::getKelasByUnit();

        self::view('ruangan/index', [
            'items' => $items,
            'bangunanList' => $bangunanList,
            'pegawaiList' => $pegawaiList,
            'kelasListByUnit' => $kelasListByUnit
        ], 'Master Ruangan & Gedung', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Data Ruangan']
        ]);
    }

    public static function ruanganStore(): void
    {
        CSRF::validate();

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $nama = trim($_POST['nama_ruangan'] ?? '');
        $kode = trim($_POST['kode_ruangan'] ?? '');
        $jenis = trim($_POST['jenis_ruangan'] ?? 'Ruang Kelas');
        $unit = trim($_POST['unit'] ?? 'Semua');
        $lokasi = trim($_POST['lokasi_gedung'] ?? 'Gedung Utama');
        $pj = trim($_POST['penanggung_jawab'] ?? '');
        $kapasitas = (int)($_POST['kapasitas'] ?? 0);
        $bangunanId = !empty($_POST['bangunan_id']) ? (int)$_POST['bangunan_id'] : null;
        $lantai = max(1, (int)($_POST['lantai'] ?? 1));
        $keterangan = trim($_POST['keterangan'] ?? '') ?: null;

        $panjang = (float)str_replace(',', '.', $_POST['panjang'] ?? '0');
        $lebar = (float)str_replace(',', '.', $_POST['lebar'] ?? '0');
        $luas = (float)str_replace(',', '.', $_POST['luas'] ?? '0');
        if ($luas <= 0 && $panjang > 0 && $lebar > 0) {
            $luas = $panjang * $lebar;
        }

        $bgn = null;
        if ($bangunanId) {
            $bgn = SarprasModel::getBangunanById($bangunanId);
            if ($bgn) {
                $lokasi = $bgn['nama_bangunan'] . ' (Lt. ' . $lantai . ')';
            }
        }

        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama ruangan wajib diisi!';
            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/ruangan'));
            Response::redirect($redirectUrl);
            return;
        }

        if (empty($kode)) {
            $prefix = $bangunanId ? 'R-B' . $bangunanId . '-' : 'R-';
            $kode = $prefix . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nama), 0, 5)) . '-' . rand(10, 99);
        }

        $data = [
            'bangunan_id' => $bangunanId,
            'kode_ruangan' => $kode,
            'nama_ruangan' => $nama,
            'jenis_ruangan' => $jenis,
            'lantai' => $lantai,
            'unit' => $unit,
            'lokasi_gedung' => $lokasi,
            'penanggung_jawab' => $pj ?: null,
            'kapasitas' => $kapasitas,
            'panjang' => $panjang,
            'lebar' => $lebar,
            'luas' => $luas,
            'keterangan' => $keterangan
        ];

        if ($id) {
            SarprasModel::updateRuangan($id, $data);
            $_SESSION['flash_success'] = "Ruangan '{$nama}' berhasil diperbarui!";
        } else {
            SarprasModel::insertRuangan($data);
            $msgSuffix = $bgn ? " di Gedung '{$bgn['nama_bangunan']}'" : "";
            $_SESSION['flash_success'] = "Ruangan '{$nama}' berhasil ditambahkan{$msgSuffix}!";
        }

        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/ruangan'));
        Response::redirect($redirectUrl);
    }

    public static function ruanganDelete(int $id): void
    {
        CSRF::validate();
        SarprasModel::deleteRuangan($id);
        $_SESSION['flash_success'] = 'Ruangan berhasil dihapus!';
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/ruangan'));
        Response::redirect($redirectUrl);
    }

    public static function ruanganDetail(int $id): void
    {
        SarprasModel::ensureSarprasSchema();
        $ruangan = SarprasModel::getRuanganById($id);
        if (!$ruangan) {
            $_SESSION['flash_error'] = 'Ruangan tidak ditemukan.';
            Response::redirect(url('kelola-sarpras/ruangan'));
            return;
        }

        $distribusi = SarprasModel::getDistribusiByRuangan($id);
        
        $allBarang = SarprasModel::getBarangList();
        $barangTersedia = array_filter($allBarang, function($b) {
            return ($b['jumlah'] - ($b['dipakai'] ?? 0)) > 0;
        });

        self::view('ruangan/detail', [
            'ruangan' => $ruangan,
            'distribusi' => $distribusi,
            'barangTersedia' => $barangTersedia,
            'kategoriList' => SarprasModel::getAllKategori(),
            'golonganList' => SarprasModel::getAllGolongan(),
            'kelompokList' => SarprasModel::getAllKelompok(),
            'asalAnggaranList' => SarprasModel::getAllAsalAnggaran(),
            'satuanList' => SarprasModel::getAllSatuan()
        ], 'Detail Ruangan & Aset: ' . $ruangan['nama_ruangan'], [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Data Ruangan', 'url' => url('kelola-sarpras/ruangan')],
            ['label' => 'Detail Aset']
        ]);
    }

    public static function distribusiStore(): void
    {
        CSRF::validate();

        $ruanganId = (int)$_POST['ruangan_id'];
        
        $barangIds = $_POST['barang_id'] ?? [];
        $jumlahs = $_POST['jumlah'] ?? [];
        $kondisis = $_POST['kondisi'] ?? [];
        $keterangans = $_POST['keterangan'] ?? [];

        if (!is_array($barangIds)) {
            $barangIds = [$barangIds];
            $jumlahs = [$jumlahs];
            $kondisis = [$kondisis];
            $keterangans = [$keterangans];
        }

        $berhasil = 0;
        $gagal = 0;

        foreach ($barangIds as $index => $barangId) {
            $barangId = (int)$barangId;
            if (!$barangId) continue;
            
            $jumlah = (int)($jumlahs[$index] ?? 1);
            $kondisi = trim($kondisis[$index] ?? 'Baik');
            $keterangan = trim($keterangans[$index] ?? '');
            
            $barang = SarprasModel::getBarangById($barangId);
            if (!$barang) {
                $gagal++;
                continue;
            }

            $sisa = $barang['jumlah'] - ($barang['dipakai'] ?? 0);
            if ($jumlah > $sisa) {
                $gagal++;
                continue;
            }

            SarprasModel::insertDistribusi([
                'ruangan_id' => $ruanganId,
                'barang_id' => $barangId,
                'jumlah' => $jumlah,
                'kondisi' => $kondisi,
                'keterangan' => $keterangan ?: null,
                'tanggal_distribusi' => date('Y-m-d')
            ]);
            $berhasil++;
        }

        if ($berhasil > 0) {
            $_SESSION['flash_success'] = "Berhasil mendistribusikan {$berhasil} barang ke ruangan!" . ($gagal > 0 ? " ({$gagal} gagal/stok kurang)" : "");
        } else {
            $_SESSION['flash_error'] = 'Tidak ada barang yang berhasil didistribusikan (cek sisa stok).';
        }
        
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url("kelola-sarpras/ruangan/detail/{$ruanganId}"));
        Response::redirect($redirectUrl);
    }

    public static function distribusiDelete(int $id): void
    {
        CSRF::validate();
        $dist = SarprasModel::getDistribusiById($id);
        if ($dist) {
            SarprasModel::deleteDistribusi($id);
            $_SESSION['flash_success'] = 'Barang berhasil ditarik/dihapus dari ruangan!';
            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url("kelola-sarpras/ruangan/detail/{$dist['ruangan_id']}"));
            Response::redirect($redirectUrl);
        } else {
            $_SESSION['flash_error'] = 'Data distribusi tidak ditemukan!';
            $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/ruangan'));
            Response::redirect($redirectUrl);
        }
    }

    // ΓöÇΓöÇ MASTER KATEGORI ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function kategoriList(): void
    {
        $items = SarprasModel::getAllKategori();

        self::view('kategori/index', [
            'items' => $items
        ], 'Master Kategori Sarpras', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Kategori Barang']
        ]);
    }

    public static function getPenyusutanCalculation(int $tahun, int $bulan): array
    {
        $allBarang = SarprasModel::getBarangList([], 10000, 0);
        $items = [];
        
        $totalHargaAwal = 0;
        $totalNilaiSisa = 0;
        $totalAkumulasi = 0;
        $totalNilaiBuku = 0;
        $totalPenyusutanTahun = 0;
        $totalPenyusutanBulan = 0;
        
        $targetYear = $tahun;
        $targetMonth = $bulan;
        $targetDecimal = $targetYear + ($targetMonth / 12);
        
        foreach ($allBarang as $b) {
            $hargaAwal = (float)($b['harga_perolehan'] ?? 0);
            if ($hargaAwal <= 0) continue;
            
            $tahunPerolehan = date('Y');
            $bulanPerolehan = 1;
            
            if (!empty($b['tanggal_perolehan'])) {
                $tahunPerolehan = (int)date('Y', strtotime($b['tanggal_perolehan']));
                $bulanPerolehan = (int)date('m', strtotime($b['tanggal_perolehan']));
            } elseif (!empty($b['tahun_pengadaan'])) {
                $tahunPerolehan = (int)$b['tahun_pengadaan'];
            }
            
            $masaManfaatTahun = (int)($b['masa_manfaat'] ?? 5);
            if ($masaManfaatTahun <= 0) $masaManfaatTahun = 5;
            
            $startDecimal = $tahunPerolehan + ($bulanPerolehan / 12);
            $umurPakaiTahun = $targetDecimal - $startDecimal;
            if ($umurPakaiTahun < 0) $umurPakaiTahun = 0;
            
            $nilaiSisa = $hargaAwal * 0.1; // 10% Nilai Residu
            $penyusutanPerTahun = ($hargaAwal - $nilaiSisa) / $masaManfaatTahun;
            $penyusutanPerBulan = $penyusutanPerTahun / 12;
            
            $akumulasiPenyusutan = $penyusutanPerTahun * $umurPakaiTahun;
            if ($akumulasiPenyusutan > ($hargaAwal - $nilaiSisa)) {
                $akumulasiPenyusutan = $hargaAwal - $nilaiSisa;
            }
            
            $nilaiBuku = $hargaAwal - $akumulasiPenyusutan;
            
            $totalHargaAwal += $hargaAwal;
            $totalNilaiSisa += $nilaiSisa;
            $totalAkumulasi += $akumulasiPenyusutan;
            $totalNilaiBuku += $nilaiBuku;
            $totalPenyusutanTahun += $penyusutanPerTahun;
            $totalPenyusutanBulan += $penyusutanPerBulan;
            
            $items[] = [
                'id' => $b['id'] ?? null,
                'kode_barang' => $b['kode_barang'],
                'nama_barang' => $b['nama_barang'],
                'merk' => $b['merk'] ?? '',
                'spesifikasi' => $b['spesifikasi'] ?? '',
                'kategori' => $b['nama_kategori'] ?? '-',
                'ruangan' => $b['nama_ruangan'] ?? 'Tanpa Ruangan',
                'lokasi_gedung' => $b['lokasi_gedung'] ?? '-',
                'tanggal_perolehan' => !empty($b['tanggal_perolehan']) ? date('d/m/Y', strtotime($b['tanggal_perolehan'])) : (!empty($b['tahun_pengadaan']) ? (string)$b['tahun_pengadaan'] : '-'),
                'harga_awal' => $hargaAwal,
                'nilai_sisa' => $nilaiSisa,
                'masa_manfaat' => $masaManfaatTahun,
                'umur_pakai_tahun' => $umurPakaiTahun,
                'penyusutan_per_tahun' => $penyusutanPerTahun,
                'penyusutan_per_bulan' => $penyusutanPerBulan,
                'akumulasi_penyusutan' => $akumulasiPenyusutan,
                'nilai_buku' => $nilaiBuku
            ];
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $namaBulan = $months[$targetMonth] ?? ('Bulan ' . $targetMonth);

        return [
            'items' => $items,
            'tahun' => $targetYear,
            'bulan' => str_pad((string)$targetMonth, 2, '0', STR_PAD_LEFT),
            'namaBulan' => $namaBulan,
            'totalItems' => count($items),
            'totalHargaAwal' => $totalHargaAwal,
            'totalNilaiSisa' => $totalNilaiSisa,
            'totalAkumulasi' => $totalAkumulasi,
            'totalNilaiBuku' => $totalNilaiBuku,
            'totalPenyusutanTahun' => $totalPenyusutanTahun,
            'totalPenyusutanBulan' => $totalPenyusutanBulan,
        ];
    }

    public static function penyusutanList(): void
    {
        $tahunF = (int)($_GET['tahun'] ?? date('Y'));
        $bulanF = (int)($_GET['bulan'] ?? date('m'));
        
        $data = self::getPenyusutanCalculation($tahunF, $bulanF);

        self::view('penyusutan/index', $data, 'Laporan Penyusutan Aset', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Penyusutan Aset']
        ]);
    }

    public static function penyusutanCetak(): void
    {
        $tahunF = (int)($_GET['tahun'] ?? date('Y'));
        $bulanF = (int)($_GET['bulan'] ?? date('m'));

        $data = self::getPenyusutanCalculation($tahunF, $bulanF);

        $kopSurat = SarprasModel::getSetting('sarpras_kop_surat');
        $kepalaId = SarprasModel::getSetting('sarpras_kepala_id');
        $namaKepalaSarpras = '';
        $niyKepalaSarpras = '';
        
        if ($kepalaId) {
            $db = Database::getInstance();
            $peg = $db->find("SELECT nama, niy FROM pegawai WHERE id = ?", [$kepalaId]);
            if ($peg) {
                $namaKepalaSarpras = $peg['nama'];
                $niyKepalaSarpras = $peg['niy'];
            }
        }

        extract(array_merge($data, [
            'kopSurat' => $kopSurat,
            'namaKepalaSarpras' => $namaKepalaSarpras,
            'niyKepalaSarpras' => $niyKepalaSarpras,
        ]));

        include BASE_PATH . '/modules/kelola-sarpras/views/penyusutan/cetak.php';
        exit;
    }

    public static function penyusutanExportExcel(): void
    {
        $tahunF = (int)($_GET['tahun'] ?? date('Y'));
        $bulanF = (int)($_GET['bulan'] ?? date('m'));

        $data = self::getPenyusutanCalculation($tahunF, $bulanF);

        $headers = [
            'No',
            'Kode Barang',
            'Nama Aset',
            'Merk / Model',
            'Kategori',
            'Ruangan / Lokasi',
            'Tanggal Perolehan',
            'Masa Manfaat (Tahun)',
            'Umur Pakai (Tahun)',
            'Harga Perolehan (Rp)',
            'Nilai Residu 10% (Rp)',
            'Penyusutan Per Tahun (Rp)',
            'Penyusutan Per Bulan (Rp)',
            'Akumulasi Penyusutan (Rp)',
            'Nilai Buku Saat Ini (Rp)'
        ];

        $rows = [];
        $no = 1;
        foreach ($data['items'] as $item) {
            $rows[] = [
                'no' => $no++,
                'kode_barang' => $item['kode_barang'],
                'nama_barang' => $item['nama_barang'],
                'merk' => !empty($item['merk']) ? $item['merk'] : '-',
                'kategori' => $item['kategori'],
                'ruangan' => $item['ruangan'],
                'tanggal_perolehan' => $item['tanggal_perolehan'],
                'masa_manfaat' => $item['masa_manfaat'],
                'umur_pakai' => round($item['umur_pakai_tahun'], 2),
                'harga_awal' => (float)$item['harga_awal'],
                'nilai_sisa' => (float)$item['nilai_sisa'],
                'penyusutan_tahun' => (float)$item['penyusutan_per_tahun'],
                'penyusutan_bulan' => (float)$item['penyusutan_per_bulan'],
                'akumulasi_penyusutan' => (float)$item['akumulasi_penyusutan'],
                'nilai_buku' => (float)$item['nilai_buku']
            ];
        }

        // Baris Total / Rekapitulasi di bagian bawah
        $rows[] = [
            'no' => '',
            'kode_barang' => '',
            'nama_barang' => 'TOTAL KESELURUHAN',
            'merk' => '',
            'kategori' => '',
            'ruangan' => '',
            'tanggal_perolehan' => '',
            'masa_manfaat' => '',
            'umur_pakai' => '',
            'harga_awal' => (float)$data['totalHargaAwal'],
            'nilai_sisa' => (float)$data['totalNilaiSisa'],
            'penyusutan_tahun' => (float)$data['totalPenyusutanTahun'],
            'penyusutan_bulan' => (float)$data['totalPenyusutanBulan'],
            'akumulasi_penyusutan' => (float)$data['totalAkumulasi'],
            'nilai_buku' => (float)$data['totalNilaiBuku']
        ];

        $filename = 'Laporan_Penyusutan_Aset_' . $data['bulan'] . '_' . $data['tahun'] . '.xls';
        ExcelHelper::exportXLS($filename, $headers, $rows, 'Penyusutan Aset');
    }

    public static function laporanList(): void
    {
        $ruangan_id = $_GET['ruangan_id'] ?? '';
        $kategori_id = $_GET['kategori_id'] ?? '';
        $view_mode = $_GET['view_mode'] ?? 'grouped'; // 'grouped' (per ruangan) or 'table'
        
        $filters = [];
        if (!empty($ruangan_id)) {
            $filters['ruangan_id'] = $ruangan_id;
        }
        if (!empty($kategori_id)) {
            $filters['kategori_id'] = (int)$kategori_id;
        }
        
        $laporanData = SarprasModel::getLaporanAsetGrouped($filters);
        $ruanganList = SarprasModel::getAllRuangan();
        $kategoriList = SarprasModel::getAllKategori();
        
        self::view('laporan/index', [
            'laporan' => $laporanData,
            'ruanganList' => $ruanganList,
            'kategoriList' => $kategoriList,
            'filter_ruangan' => $ruangan_id,
            'filter_kategori' => $kategori_id,
            'view_mode' => $view_mode,
            'statBaik' => $laporanData['rekap']['grand_stat_baik'],
            'statRusakRingan' => $laporanData['rekap']['grand_stat_rusak_ringan'],
            'statRusakBerat' => $laporanData['rekap']['grand_stat_rusak_berat'],
            'totalAset' => $laporanData['rekap']['grand_total_items'],
            'totalQty' => $laporanData['rekap']['grand_total_qty'],
            'totalNilai' => $laporanData['rekap']['grand_total_nilai']
        ], 'Laporan Kondisi & Inventaris Aset', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Laporan Aset']
        ]);
    }

    public static function kategoriStore(): void
    {
        CSRF::validate();

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $nama = trim($_POST['nama_kategori'] ?? '');
        $kode = trim($_POST['kode_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama kategori wajib diisi!';
            Response::redirect(url('kelola-sarpras/kategori'));
            return;
        }

        if (empty($kode)) {
            $kode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nama), 0, 3));
        }

        $data = [
            'kode_kategori' => $kode,
            'nama_kategori' => $nama,
            'deskripsi' => $deskripsi ?: null
        ];

        if ($id) {
            SarprasModel::updateKategori($id, $data);
            $_SESSION['flash_success'] = "Kategori '{$nama}' berhasil diperbarui!";
        } else {
            SarprasModel::insertKategori($data);
            $_SESSION['flash_success'] = "Kategori '{$nama}' berhasil ditambahkan!";
        }

        Response::redirect(url('kelola-sarpras/kategori'));
    }

    public static function kategoriDelete(int $id): void
    {
        CSRF::validate();
        SarprasModel::deleteKategori($id);
        $_SESSION['flash_success'] = 'Kategori berhasil dihapus!';
        Response::redirect(url('kelola-sarpras/kategori'));
    }

    // ΓöÇΓöÇ EXPORT EXCEL & CETAK LABEL ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function exportExcel(): void
    {
        $items = SarprasModel::getBarangList([], 5000, 0);

        $headers = [
            'No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Ruangan / Lokasi', 
            'Unit / Jenjang', 'Merk / Model', 'Nomor Seri', 'Jumlah', 'Satuan', 
            'Kondisi', 'Status', 'Sumber Dana', 'Tahun Pengadaan', 'Harga Satuan (Rp)', 'Total Nilai (Rp)'
        ];

        $exportRows = [];
        $no = 1;
        foreach ($items as $row) {
            $totalNilai = (float)$row['jumlah'] * (float)$row['harga_perolehan'];
            $exportRows[] = [
                $no++,
                (string)$row['kode_barang'],
                (string)$row['nama_barang'],
                (string)($row['nama_kategori'] ?? '-'),
                (string)($row['nama_ruangan'] ?? '-'),
                (string)$row['unit'],
                (string)($row['merk_model'] ?? '-'),
                (string)($row['nomor_seri'] ?? '-'),
                (int)$row['jumlah'],
                (string)$row['satuan'],
                (string)$row['kondisi'],
                (string)$row['status'],
                (string)($row['sumber_dana'] ?? '-'),
                (string)($row['tahun_pengadaan'] ?? '-'),
                (float)$row['harga_perolehan'],
                $totalNilai
            ];
        }

        ExcelHelper::exportExcel('Rekap_Inventaris_Sarpras_BIP_' . date('Ymd_His') . '.xlsx', $headers, $exportRows, 'Inventaris Sarpras');
    }

    public static function cetakLabelIndex(): void
    {
        $ruanganId = $_GET['ruangan_id'] ?? null;
        $search = trim($_GET['search'] ?? '');
        $items = [];
        $db = Database::getInstance();
        $kdExpr = SarprasModel::getDistribusiKondisiExpr();

        if ($ruanganId !== null && $ruanganId !== '') {
            if ($ruanganId === 'all') {
                $distItems = $db->query("
                    SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                           r.nama_ruangan, d.ruangan_id, b.unit
                    FROM sarpras_distribusi d 
                    JOIN sarpras_barang b ON d.barang_id = b.id 
                    JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                    " . ($search !== '' ? "WHERE (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)" : "") . "
                    ORDER BY r.nama_ruangan ASC, b.nama_barang ASC
                ", $search !== '' ? ["%$search%", "%$search%", "%$search%"] : [])->fetchAll();

                $brgItems = $db->query("
                    SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, b.jumlah, b.kondisi,
                           COALESCE(r.nama_ruangan, 'Belum Ditempatkan') AS nama_ruangan, b.ruangan_id, b.unit
                    FROM sarpras_barang b 
                    LEFT JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                    WHERE b.id NOT IN (SELECT DISTINCT barang_id FROM sarpras_distribusi)
                    " . ($search !== '' ? "AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)" : "") . "
                    ORDER BY b.nama_barang ASC
                ", $search !== '' ? ["%$search%", "%$search%", "%$search%"] : [])->fetchAll();

                $items = array_merge($distItems, $brgItems);
            } else {
                $distItems = $db->query("
                    SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                           r.nama_ruangan, d.ruangan_id, b.unit
                    FROM sarpras_distribusi d 
                    JOIN sarpras_barang b ON d.barang_id = b.id 
                    JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                    WHERE d.ruangan_id = ?
                    " . ($search !== '' ? "AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)" : "") . "
                    ORDER BY b.nama_barang ASC
                ", $search !== '' ? [$ruanganId, "%$search%", "%$search%", "%$search%"] : [$ruanganId])->fetchAll();

                $brgItems = $db->query("
                    SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, b.jumlah, b.kondisi,
                           r.nama_ruangan, b.ruangan_id, b.unit
                    FROM sarpras_barang b 
                    JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                    WHERE b.ruangan_id = ?
                      AND b.id NOT IN (SELECT barang_id FROM sarpras_distribusi WHERE ruangan_id = ?)
                    " . ($search !== '' ? "AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)" : "") . "
                    ORDER BY b.nama_barang ASC
                ", $search !== '' ? [$ruanganId, $ruanganId, "%$search%", "%$search%", "%$search%"] : [$ruanganId, $ruanganId])->fetchAll();

                $items = array_merge($distItems, $brgItems);
            }
        } elseif ($search !== '') {
            $distItems = $db->query("
                SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                       b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                       b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                       r.nama_ruangan, d.ruangan_id, b.unit
                FROM sarpras_distribusi d 
                JOIN sarpras_barang b ON d.barang_id = b.id 
                JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                WHERE (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)
                ORDER BY r.nama_ruangan ASC, b.nama_barang ASC
            ", ["%$search%", "%$search%", "%$search%"])->fetchAll();

            $brgItems = $db->query("
                SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                       b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                       b.nomor_seri, b.jumlah, b.kondisi,
                       COALESCE(r.nama_ruangan, 'Belum Ditempatkan') AS nama_ruangan, b.ruangan_id, b.unit
                FROM sarpras_barang b 
                LEFT JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                WHERE b.id NOT IN (SELECT DISTINCT barang_id FROM sarpras_distribusi)
                  AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR b.merk_model LIKE ?)
                ORDER BY b.nama_barang ASC
            ", ["%$search%", "%$search%", "%$search%"])->fetchAll();

            $items = array_merge($distItems, $brgItems);
        }
        
        $ruangan = $db->query("
            SELECT r.id, r.nama_ruangan,
                   (SELECT COUNT(*) FROM sarpras_distribusi d WHERE d.ruangan_id = r.id) +
                   (SELECT COUNT(*) FROM sarpras_barang b WHERE b.ruangan_id = r.id AND b.id NOT IN (SELECT barang_id FROM sarpras_distribusi WHERE ruangan_id = r.id)) AS total_items
            FROM sarpras_ruangan r 
            ORDER BY r.nama_ruangan
        ")->fetchAll();
        
        self::view('cetak-label/index', [
            'ruangan' => $ruangan,
            'items' => $items,
            'selectedRuangan' => $ruanganId,
            'search' => $search
        ], 'Cetak Label Barcode & QR', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Cetak Label Barcode & QR']
        ]);
    }

    public static function cetakLabelPrint(): void
    {
        $ruanganId = $_GET['ruangan_id'] ?? null;
        $ids = $_GET['ids'] ?? '';
        $barangId = $_GET['barang_id'] ?? null;
        $format = $_GET['format'] ?? 'barcode'; // 'barcode', 'qr', 'both'
        $mode = $_GET['mode'] ?? 'per_unit'; // 'per_unit' or 'per_item'
        $size = $_GET['size'] ?? 'standard'; // 'standard', 'compact', 'thermal'
        
        if (!$ruanganId && empty($ids) && !$barangId) {
            $_SESSION['flash_error'] = 'Tidak ada barang yang dipilih untuk dicetak!';
            Response::redirect(url('kelola-sarpras/cetak-label'));
            return;
        }

        $db = Database::getInstance();
        $items = [];
        $kdExpr = SarprasModel::getDistribusiKondisiExpr();

        if ($barangId) {
            $items = $db->query("
                SELECT b.id AS barang_id, b.id AS uid, 'barang' AS source_type,
                       b.nama_barang, b.kode_barang, b.merk_model AS merk, b.nomor_seri,
                       b.jumlah, b.kondisi, b.unit, COALESCE(r.nama_ruangan, '-') AS nama_ruangan
                FROM sarpras_barang b
                LEFT JOIN sarpras_ruangan r ON b.ruangan_id = r.id
                WHERE b.id = ?
            ", [$barangId])->fetchAll();
        } elseif (!empty($ids)) {
            $idArray = array_filter(explode(',', $ids));
            $distIds = [];
            $brgIds = [];
            foreach ($idArray as $id) {
                $id = trim($id);
                if (str_starts_with($id, 'brg_')) {
                    $brgIds[] = (int)substr($id, 4);
                } elseif (str_starts_with($id, 'dist_')) {
                    $distIds[] = (int)substr($id, 5);
                } else {
                    $distIds[] = (int)$id;
                }
            }

            if (!empty($distIds)) {
                $placeholders = str_repeat('?,', count($distIds) - 1) . '?';
                $distItems = $db->query("
                    SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                           r.nama_ruangan, d.ruangan_id, b.unit
                    FROM sarpras_distribusi d 
                    JOIN sarpras_barang b ON d.barang_id = b.id 
                    JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                    WHERE d.id IN ($placeholders)
                ", $distIds)->fetchAll();
                $items = array_merge($items, $distItems);
            }

            if (!empty($brgIds)) {
                $placeholders = str_repeat('?,', count($brgIds) - 1) . '?';
                $brgItems = $db->query("
                    SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, b.jumlah, b.kondisi,
                           COALESCE(r.nama_ruangan, '-') AS nama_ruangan, b.ruangan_id, b.unit
                    FROM sarpras_barang b 
                    LEFT JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                    WHERE b.id IN ($placeholders)
                ", $brgIds)->fetchAll();
                $items = array_merge($items, $brgItems);
            }
        } elseif ($ruanganId) {
            if ($ruanganId === 'all') {
                $distItems = $db->query("
                    SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                           r.nama_ruangan, d.ruangan_id, b.unit
                    FROM sarpras_distribusi d 
                    JOIN sarpras_barang b ON d.barang_id = b.id 
                    JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                    ORDER BY r.nama_ruangan ASC, b.nama_barang ASC
                ")->fetchAll();

                $brgItems = $db->query("
                    SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, b.jumlah, b.kondisi,
                           COALESCE(r.nama_ruangan, 'Belum Ditempatkan') AS nama_ruangan, b.ruangan_id, b.unit
                    FROM sarpras_barang b 
                    LEFT JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                    WHERE b.id NOT IN (SELECT DISTINCT barang_id FROM sarpras_distribusi)
                    ORDER BY b.nama_barang ASC
                ")->fetchAll();

                $items = array_merge($distItems, $brgItems);
            } else {
                $distItems = $db->query("
                    SELECT d.id AS uid, 'distribusi' AS source_type, d.id AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, d.jumlah, {$kdExpr} AS kondisi,
                           r.nama_ruangan, d.ruangan_id, b.unit
                    FROM sarpras_distribusi d 
                    JOIN sarpras_barang b ON d.barang_id = b.id 
                    JOIN sarpras_ruangan r ON d.ruangan_id = r.id 
                    WHERE d.ruangan_id = ?
                    ORDER BY b.nama_barang ASC
                ", [$ruanganId])->fetchAll();

                $brgItems = $db->query("
                    SELECT b.id AS uid, 'barang' AS source_type, NULL AS distribusi_id,
                           b.id AS barang_id, b.nama_barang, b.kode_barang, b.merk_model AS merk,
                           b.nomor_seri, b.jumlah, b.kondisi,
                           r.nama_ruangan, b.ruangan_id, b.unit
                    FROM sarpras_barang b 
                    JOIN sarpras_ruangan r ON b.ruangan_id = r.id 
                    WHERE b.ruangan_id = ?
                      AND b.id NOT IN (SELECT barang_id FROM sarpras_distribusi WHERE ruangan_id = ?)
                    ORDER BY b.nama_barang ASC
                ", [$ruanganId, $ruanganId])->fetchAll();

                $items = array_merge($distItems, $brgItems);
            }
        }

        if (empty($items)) {
            $_SESSION['flash_error'] = 'Tidak ada barang yang ditemukan untuk dicetak!';
            Response::redirect(url('kelola-sarpras/cetak-label' . ($ruanganId ? '?ruangan_id=' . $ruanganId : '')));
            return;
        }

        include BASE_PATH . '/modules/kelola-sarpras/views/cetak-label/cetak_label.php';
        exit;
    }

    // ΓöÇΓöÇ DATA ASET HIERARKI (DIARAHKAN LANGSUNG KE DATA TANAH) ΓöÇΓöÇΓöÇΓöÇ
    public static function dataAset(): void
    {
        Response::redirect(url('kelola-sarpras/tanah'));
    }

    // ΓöÇΓöÇ DATA TANAH (ASET TANAH) ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function tanahList(): void
    {
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'status_kepemilikan' => trim($_GET['status_kepemilikan'] ?? '')
        ];

        $items = SarprasModel::getTanahList($filters);
        $allBangunan = SarprasModel::getBangunanList();
        $allRuangan = SarprasModel::getAllRuangan();
        $pegawaiList = SarprasModel::getPegawaiList();

        // Map ruangan by bangunan_id
        $ruanganByBangunan = [];
        foreach ($allRuangan as $r) {
            $bId = (int)($r['bangunan_id'] ?? 0);
            $ruanganByBangunan[$bId][] = $r;
        }

        // Map bangunan by tanah_id & attach ruangan
        $bangunanByTanah = [];
        foreach ($allBangunan as $b) {
            $b['ruangan_list'] = $ruanganByBangunan[$b['id']] ?? [];
            $tId = (int)($b['tanah_id'] ?? 0);
            $bangunanByTanah[$tId][] = $b;
        }

        // Attach bangunan_list to each tanah
        foreach ($items as &$t) {
            $t['bangunan_list'] = $bangunanByTanah[$t['id']] ?? [];
        }
        unset($t);
        
        // Ringkasan untuk KPI card
        $totalBidang = count($items);
        $totalLuas = 0;
        $totalNilai = 0;
        $totalBangunan = 0;
        foreach ($items as $t) {
            $totalLuas += (float)$t['luas'];
            $totalNilai += (float)$t['harga_perolehan'];
            $totalBangunan += (int)$t['total_bangunan'];
        }

        self::view('tanah/index', [
            'items' => $items,
            'filters' => $filters,
            'allBangunan' => $allBangunan,
            'pegawaiList' => $pegawaiList,
            'summary' => [
                'total_bidang' => $totalBidang,
                'total_luas' => $totalLuas,
                'total_nilai' => $totalNilai,
                'total_bangunan' => $totalBangunan
            ]
        ], 'Data Aset Tanah', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Data Aset'],
            ['label' => 'Tanah']
        ]);
    }

    public static function tanahStore(): void
    {
        CSRF::validate();

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        if ($id) {
            self::tanahUpdate($id);
            return;
        }

        $nama = trim($_POST['nama_tanah'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama bidang tanah wajib diisi!';
            Response::redirect(url('kelola-sarpras/tanah'));
            return;
        }

        $panjang = (float)str_replace(',', '.', $_POST['panjang'] ?? '0');
        $lebar = (float)str_replace(',', '.', $_POST['lebar'] ?? '0');
        $luas = (float)str_replace(',', '.', $_POST['luas'] ?? '0');
        if ($luas <= 0 && $panjang > 0 && $lebar > 0) {
            $luas = $panjang * $lebar;
        }

        // Parse harga perolehan (bersihkan format pemisah ribuan)
        $hargaStr = preg_replace('/[^0-9]/', '', $_POST['harga_perolehan'] ?? '0');
        $harga = (float)$hargaStr;

        // Handle multiple uploads gambar sertifikat
        $uploadedImages = [];
        if (!empty($_FILES['gambar_sertifikat']['name'][0])) {
            $uploadDir = BASE_PATH . '/public/uploads/sarpras/sertifikat/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $countFiles = count($_FILES['gambar_sertifikat']['name']);
            for ($i = 0; $i < $countFiles; $i++) {
                if ($_FILES['gambar_sertifikat']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['gambar_sertifikat']['tmp_name'][$i];
                    $ext = strtolower(pathinfo($_FILES['gambar_sertifikat']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                        $fileName = 'sertifikat_' . time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $dest = $uploadDir . $fileName;
                        if (move_uploaded_file($tmpName, $dest)) {
                            $uploadedImages[] = 'uploads/sarpras/sertifikat/' . $fileName;
                        }
                    }
                }
            }
        }

        $data = [
            'nama_tanah' => $nama,
            'no_sertifikat' => trim($_POST['no_sertifikat'] ?? '') ?: null,
            'status_kepemilikan' => trim($_POST['status_kepemilikan'] ?? 'SHM') ?: 'SHM',
            'panjang' => $panjang,
            'lebar' => $lebar,
            'luas' => $luas,
            'tahun_perolehan' => !empty($_POST['tahun_perolehan']) ? (int)$_POST['tahun_perolehan'] : null,
            'harga_perolehan' => $harga,
            'alamat_lokasi' => trim($_POST['alamat_lokasi'] ?? '') ?: null,
            'gambar_sertifikat' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'keterangan' => trim($_POST['keterangan'] ?? '') ?: null
        ];

        SarprasModel::insertTanah($data);

        $_SESSION['flash_success'] = "Data Aset Tanah '{$nama}' berhasil ditambahkan!";
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/tanah'));
        Response::redirect($redirectUrl);
    }

    public static function tanahUpdate(int $id): void
    {
        CSRF::validate();

        $tanah = SarprasModel::getTanahById($id);
        if (!$tanah) {
            $_SESSION['flash_error'] = 'Data aset tanah tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/tanah'));
            return;
        }

        $nama = trim($_POST['nama_tanah'] ?? '');
        if (empty($nama)) {
            $_SESSION['flash_error'] = 'Nama bidang tanah wajib diisi!';
            Response::redirect(url('kelola-sarpras/tanah'));
            return;
        }

        $panjang = (float)str_replace(',', '.', $_POST['panjang'] ?? '0');
        $lebar = (float)str_replace(',', '.', $_POST['lebar'] ?? '0');
        $luas = (float)str_replace(',', '.', $_POST['luas'] ?? '0');
        if ($luas <= 0 && $panjang > 0 && $lebar > 0) {
            $luas = $panjang * $lebar;
        }

        $hargaStr = preg_replace('/[^0-9]/', '', $_POST['harga_perolehan'] ?? '0');
        $harga = (float)$hargaStr;

        // Ambil sertifikat gambar lama yang masih dipertahankan
        $existingImages = $tanah['gambar_sertifikat_list'] ?? [];
        if (isset($_POST['retained_images']) && is_array($_POST['retained_images'])) {
            $existingImages = array_values(array_intersect($existingImages, $_POST['retained_images']));
        }

        // Upload tambahan gambar baru jika ada
        if (!empty($_FILES['gambar_sertifikat']['name'][0])) {
            $uploadDir = BASE_PATH . '/public/uploads/sarpras/sertifikat/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $countFiles = count($_FILES['gambar_sertifikat']['name']);
            for ($i = 0; $i < $countFiles; $i++) {
                if ($_FILES['gambar_sertifikat']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['gambar_sertifikat']['tmp_name'][$i];
                    $ext = strtolower(pathinfo($_FILES['gambar_sertifikat']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                        $fileName = 'sertifikat_' . time() . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $dest = $uploadDir . $fileName;
                        if (move_uploaded_file($tmpName, $dest)) {
                            $existingImages[] = 'uploads/sarpras/sertifikat/' . $fileName;
                        }
                    }
                }
            }
        }

        $data = [
            'nama_tanah' => $nama,
            'no_sertifikat' => trim($_POST['no_sertifikat'] ?? '') ?: null,
            'status_kepemilikan' => trim($_POST['status_kepemilikan'] ?? 'SHM') ?: 'SHM',
            'panjang' => $panjang,
            'lebar' => $lebar,
            'luas' => $luas,
            'tahun_perolehan' => !empty($_POST['tahun_perolehan']) ? (int)$_POST['tahun_perolehan'] : null,
            'harga_perolehan' => $harga,
            'alamat_lokasi' => trim($_POST['alamat_lokasi'] ?? '') ?: null,
            'gambar_sertifikat' => !empty($existingImages) ? json_encode($existingImages) : null,
            'keterangan' => trim($_POST['keterangan'] ?? '') ?: null
        ];

        SarprasModel::updateTanah($id, $data);

        $_SESSION['flash_success'] = "Data Aset Tanah '{$nama}' berhasil diperbarui!";
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/tanah'));
        Response::redirect($redirectUrl);
    }

    public static function tanahDelete(int $id): void
    {
        CSRF::validate();
        $tanah = SarprasModel::getTanahById($id);
        if ($tanah) {
            SarprasModel::deleteTanah($id);
            $_SESSION['flash_success'] = "Data Tanah '{$tanah['nama_tanah']}' berhasil dihapus!";
        } else {
            $_SESSION['flash_error'] = 'Data tanah tidak ditemukan!';
        }
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/tanah'));
        Response::redirect($redirectUrl);
    }

    public static function tanahCetakPdf(): void
    {
        $items = SarprasModel::getTanahList();
        
        $totalBidang = count($items);
        $totalLuas = 0;
        $totalNilai = 0;
        $totalBangunan = 0;
        foreach ($items as $t) {
            $totalLuas += (float)$t['luas'];
            $totalNilai += (float)$t['harga_perolehan'];
            $totalBangunan += (int)$t['total_bangunan'];
        }

        include BASE_PATH . '/modules/kelola-sarpras/views/tanah/cetak_pdf.php';
        exit;
    }

    // ΓöÇΓöÇ DATA BANGUNAN ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function bangunanList(): void
    {
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'tanah_id' => trim($_GET['tanah_id'] ?? ''),
            'kondisi_bangunan' => trim($_GET['kondisi_bangunan'] ?? '')
        ];

        $items = SarprasModel::getBangunanList($filters);
        $tanahList = SarprasModel::getTanahList();
        $ruanganList = SarprasModel::getAllRuangan();
        $pegawaiList = SarprasModel::getPegawaiList();

        $ruanganByBangunan = [];
        foreach ($ruanganList as $r) {
            if (!empty($r['bangunan_id'])) {
                $ruanganByBangunan[$r['bangunan_id']][] = $r;
            }
        }

        self::view('bangunan/index', [
            'items' => $items,
            'tanahList' => $tanahList,
            'filters' => $filters,
            'ruanganByBangunan' => $ruanganByBangunan,
            'pegawaiList' => $pegawaiList
        ], 'Data Aset Bangunan & Gedung', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Data Aset'],
            ['label' => 'Bangunan']
        ]);
    }

    public static function bangunanStore(): void
    {
        CSRF::validate();

        $nama = trim($_POST['nama_bangunan'] ?? '');
        $tanahId = !empty($_POST['tanah_id']) ? (int)$_POST['tanah_id'] : null;

        if (empty($nama) || empty($tanahId)) {
            $_SESSION['flash_error'] = 'Nama bangunan dan bidang tanah wajib dipilih!';
            Response::redirect(url('kelola-sarpras/bangunan'));
            return;
        }

        $panjang = (float)str_replace(',', '.', $_POST['panjang'] ?? '0');
        $lebar = (float)str_replace(',', '.', $_POST['lebar'] ?? '0');
        $luas = (float)str_replace(',', '.', $_POST['luas_bangunan'] ?? '0');
        if ($luas <= 0 && $panjang > 0 && $lebar > 0) {
            $luas = $panjang * $lebar;
        }

        $biayaRaw = $_POST['harga_perolehan'] ?? $_POST['biaya_pembangunan'] ?? '0';
        $biayaStr = preg_replace('/[^0-9]/', '', $biayaRaw);
        $biaya = (float)$biayaStr;

        // Foto bangunan upload jika ada
        $fotoPath = null;
        if (!empty($_FILES['foto_bangunan']['name']) && $_FILES['foto_bangunan']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sarpras/bangunan/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['foto_bangunan']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'bgn_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_bangunan']['tmp_name'], $uploadDir . $fileName)) {
                    $fotoPath = 'uploads/sarpras/bangunan/' . $fileName;
                }
            }
        }

        $data = [
            'tanah_id' => $tanahId,
            'nama_bangunan' => $nama,
            'jumlah_lantai' => max(1, (int)($_POST['jumlah_lantai'] ?? 1)),
            'panjang' => $panjang,
            'lebar' => $lebar,
            'luas_bangunan' => $luas,
            'tahun_dibangun' => !empty($_POST['tahun_dibangun']) ? (int)$_POST['tahun_dibangun'] : null,
            'masa_manfaat' => max(1, (int)($_POST['masa_manfaat'] ?? 20)),
            'kondisi_bangunan' => trim($_POST['kondisi_bangunan'] ?? 'Baik'),
            'sumber_dana' => trim($_POST['sumber_dana'] ?? 'Yayasan'),
            'biaya_pembangunan' => $biaya,
            'foto_bangunan' => $fotoPath,
            'keterangan' => trim($_POST['keterangan'] ?? '') ?: null
        ];

        SarprasModel::insertBangunan($data);

        $_SESSION['flash_success'] = "Bangunan/Gedung '{$nama}' berhasil ditambahkan!";
        
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/bangunan'));
        Response::redirect($redirectUrl);
    }

    public static function bangunanUpdate(int $id): void
    {
        CSRF::validate();

        $bangunan = SarprasModel::getBangunanById($id);
        if (!$bangunan) {
            $_SESSION['flash_error'] = 'Data bangunan tidak ditemukan!';
            Response::redirect(url('kelola-sarpras/bangunan'));
            return;
        }

        $nama = trim($_POST['nama_bangunan'] ?? '');
        $tanahId = !empty($_POST['tanah_id']) ? (int)$_POST['tanah_id'] : null;

        if (empty($nama) || empty($tanahId)) {
            $_SESSION['flash_error'] = 'Nama bangunan dan bidang tanah wajib dipilih!';
            Response::redirect(url('kelola-sarpras/bangunan'));
            return;
        }

        $panjang = (float)str_replace(',', '.', $_POST['panjang'] ?? '0');
        $lebar = (float)str_replace(',', '.', $_POST['lebar'] ?? '0');
        $luas = (float)str_replace(',', '.', $_POST['luas_bangunan'] ?? '0');
        if ($luas <= 0 && $panjang > 0 && $lebar > 0) {
            $luas = $panjang * $lebar;
        }

        $biayaRaw = $_POST['harga_perolehan'] ?? $_POST['biaya_pembangunan'] ?? '0';
        $biayaStr = preg_replace('/[^0-9]/', '', $biayaRaw);
        $biaya = (float)$biayaStr;

        $fotoPath = $bangunan['foto_bangunan'];
        if (!empty($_FILES['foto_bangunan']['name']) && $_FILES['foto_bangunan']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sarpras/bangunan/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['foto_bangunan']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'bgn_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_bangunan']['tmp_name'], $uploadDir . $fileName)) {
                    $fotoPath = 'uploads/sarpras/bangunan/' . $fileName;
                }
            }
        }

        $data = [
            'tanah_id' => $tanahId,
            'nama_bangunan' => $nama,
            'jumlah_lantai' => max(1, (int)($_POST['jumlah_lantai'] ?? 1)),
            'panjang' => $panjang,
            'lebar' => $lebar,
            'luas_bangunan' => $luas,
            'tahun_dibangun' => !empty($_POST['tahun_dibangun']) ? (int)$_POST['tahun_dibangun'] : null,
            'masa_manfaat' => max(1, (int)($_POST['masa_manfaat'] ?? 20)),
            'kondisi_bangunan' => trim($_POST['kondisi_bangunan'] ?? 'Baik'),
            'sumber_dana' => trim($_POST['sumber_dana'] ?? 'Yayasan'),
            'biaya_pembangunan' => $biaya,
            'foto_bangunan' => $fotoPath,
            'keterangan' => trim($_POST['keterangan'] ?? '') ?: null
        ];

        SarprasModel::updateBangunan($id, $data);

        $_SESSION['flash_success'] = "Data Bangunan '{$nama}' berhasil diperbarui!";
        $redirectUrl = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : (!empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/bangunan'));
        Response::redirect($redirectUrl);
    }

    // ΓöÇΓöÇ REFERENSI (Golongan, Kode Kelompok, Asal Anggaran) ΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇΓöÇ
    public static function referensiList(): void
    {
        $golonganList    = SarprasModel::getGolonganList();
        $kelompokList    = SarprasModel::getKelompokList();
        $asalAnggaranList = SarprasModel::getAsalAnggaranList();
        $pegawaiList     = SarprasModel::getPegawaiList();
        
        $kopSurat       = SarprasModel::getSetting('sarpras_kop_surat');
        $kepalaSarprasId = SarprasModel::getSetting('sarpras_kepala_id');

        self::view('referensi/index', [
            'golonganList'     => $golonganList,
            'kelompokList'     => $kelompokList,
            'asalAnggaranList' => $asalAnggaranList,
            'pegawaiList'      => $pegawaiList,
            'kopSurat'         => $kopSurat,
            'kepalaSarprasId'  => $kepalaSarprasId,
        ], 'Referensi Sarpras', [
            ['label' => 'Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Referensi']
        ]);
    }

    // -- Golongan --
    public static function golonganStore(): void
    {
        CSRF::validate();
        $id   = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $kode = strtoupper(trim($_POST['kode'] ?? ''));
        $nama = trim($_POST['nama_golongan'] ?? '');

        if (empty($kode) || empty($nama)) {
            $_SESSION['flash_error'] = 'Kode dan Nama Golongan wajib diisi!';
            Response::redirect(url('kelola-sarpras/referensi') . '?tab=golongan');
            return;
        }

        if ($id) {
            SarprasModel::updateGolongan($id, ['kode' => $kode, 'nama_golongan' => $nama]);
            $_SESSION['flash_success'] = "Golongan '{$nama}' berhasil diperbarui!";
        } else {
            SarprasModel::insertGolongan(['kode' => $kode, 'nama_golongan' => $nama]);
            $_SESSION['flash_success'] = "Golongan '{$nama}' berhasil ditambahkan!";
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=golongan');
    }

    public static function golonganDelete(int $id): void
    {
        CSRF::validate();
        $item = SarprasModel::getGolonganById($id);
        if ($item) {
            SarprasModel::deleteGolongan($id);
            $_SESSION['flash_success'] = "Golongan '{$item['nama_golongan']}' berhasil dihapus!";
        } else {
            $_SESSION['flash_error'] = 'Data golongan tidak ditemukan!';
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=golongan');
    }

    // -- Kode Kelompok --
    public static function kelompokStore(): void
    {
        CSRF::validate();
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $golonganId  = (int)($_POST['golongan_id'] ?? 0);
        $kode        = strtoupper(trim($_POST['kode'] ?? ''));
        $nama        = trim($_POST['nama_kelompok'] ?? '');
        $keterangan  = trim($_POST['keterangan'] ?? '') ?: null;

        if (!$golonganId || empty($kode) || empty($nama)) {
            $_SESSION['flash_error'] = 'Golongan, Kode, dan Nama Kelompok wajib diisi!';
            Response::redirect(url('kelola-sarpras/referensi') . '?tab=kelompok');
            return;
        }

        $data = ['golongan_id' => $golonganId, 'kode' => $kode, 'nama_kelompok' => $nama, 'keterangan' => $keterangan];

        if ($id) {
            SarprasModel::updateKelompok($id, $data);
            $_SESSION['flash_success'] = "Kode Kelompok '{$nama}' berhasil diperbarui!";
        } else {
            SarprasModel::insertKelompok($data);
            $_SESSION['flash_success'] = "Kode Kelompok '{$nama}' berhasil ditambahkan!";
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=kelompok');
    }

    public static function kelompokDelete(int $id): void
    {
        CSRF::validate();
        $item = SarprasModel::getKelompokById($id);
        if ($item) {
            SarprasModel::deleteKelompok($id);
            $_SESSION['flash_success'] = "Kode Kelompok '{$item['nama_kelompok']}' berhasil dihapus!";
        } else {
            $_SESSION['flash_error'] = 'Data kode kelompok tidak ditemukan!';
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=kelompok');
    }

    // -- Asal Anggaran --
    public static function asalAnggaranStore(): void
    {
        CSRF::validate();
        $id   = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $kode = strtoupper(trim($_POST['kode'] ?? ''));
        $nama = trim($_POST['nama'] ?? '');

        if (empty($kode) || empty($nama)) {
            $_SESSION['flash_error'] = 'Kode dan Nama Asal Anggaran wajib diisi!';
            Response::redirect(url('kelola-sarpras/referensi') . '?tab=asal-anggaran');
            return;
        }

        if ($id) {
            SarprasModel::updateAsalAnggaran($id, ['kode' => $kode, 'nama' => $nama]);
            $_SESSION['flash_success'] = "Asal Anggaran '{$nama}' berhasil diperbarui!";
        } else {
            SarprasModel::insertAsalAnggaran(['kode' => $kode, 'nama' => $nama]);
            $_SESSION['flash_success'] = "Asal Anggaran '{$nama}' berhasil ditambahkan!";
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=asal-anggaran');
    }

    public static function asalAnggaranDelete(int $id): void
    {
        CSRF::validate();
        $item = SarprasModel::getAsalAnggaranById($id);
        if ($item) {
            SarprasModel::deleteAsalAnggaran($id);
            $_SESSION['flash_success'] = "Asal Anggaran '{$item['nama']}' berhasil dihapus!";
        } else {
            $_SESSION['flash_error'] = 'Data asal anggaran tidak ditemukan!';
        }
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=asal-anggaran');
    }

    public static function bangunanDelete(int $id): void
    {
        CSRF::validate();
        $bangunan = SarprasModel::getBangunanById($id);
        if ($bangunan) {
            SarprasModel::deleteBangunan($id);
            $_SESSION['flash_success'] = "Data Bangunan '{$bangunan['nama_bangunan']}' berhasil dihapus!";
        } else {
            $_SESSION['flash_error'] = 'Data bangunan tidak ditemukan!';
        }
        $redirectUrl = !empty($_POST['return_to']) ? $_POST['return_to'] : url('kelola-sarpras/bangunan');
        Response::redirect($redirectUrl);
    }

    public static function pengaturanLaporanStore(): void
    {
        CSRF::validate();
        
        $kepala_id = !empty($_POST['kepala_sarpras_id']) ? $_POST['kepala_sarpras_id'] : null;
        SarprasModel::setSetting('sarpras_kepala_id', $kepala_id);

        if (!empty($_FILES['kop_surat']['name'])) {
            $file = $_FILES['kop_surat'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $filename = 'kop_sarpras_' . time() . '.' . $ext;
                    $uploadDir = __DIR__ . '/../../../public/uploads/sarpras/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                        SarprasModel::setSetting('sarpras_kop_surat', 'uploads/sarpras/' . $filename);
                    }
                } else {
                    $_SESSION['flash_error'] = "Format file Kop Surat tidak valid. Gunakan JPG atau PNG.";
                    Response::redirect(url('kelola-sarpras/referensi') . '?tab=laporan');
                    return;
                }
            }
        }

        $_SESSION['flash_success'] = "Pengaturan laporan berhasil disimpan!";
        Response::redirect(url('kelola-sarpras/referensi') . '?tab=laporan');
    }

    public static function laporanCetak(): void
    {
        $ruangan_id = $_GET['ruangan_id'] ?? '';
        $kategori_id = $_GET['kategori_id'] ?? '';
        
        $filters = [];
        if (!empty($ruangan_id)) {
            $filters['ruangan_id'] = $ruangan_id;
        }
        if (!empty($kategori_id)) {
            $filters['kategori_id'] = (int)$kategori_id;
        }

        $laporanData = SarprasModel::getLaporanAsetGrouped($filters);
        
        $kopSurat = SarprasModel::getSetting('sarpras_kop_surat');
        $kepalaId = SarprasModel::getSetting('sarpras_kepala_id');
        $namaKepalaSarpras = '';
        $niyKepalaSarpras = '';
        
        if ($kepalaId) {
            $db = Database::getInstance();
            $peg = $db->find("SELECT nama, niy FROM pegawai WHERE id = ?", [$kepalaId]);
            if ($peg) {
                $namaKepalaSarpras = $peg['nama'];
                $niyKepalaSarpras = $peg['niy'];
            }
        }

        // Tentukan apakah cetak seluruh ruangan (berkelompok) atau ruangan tunggal
        $isGrouped = empty($ruangan_id) || $ruangan_id === 'all';
        $selectedRuanganData = null;
        if (!empty($ruangan_id) && is_numeric($ruangan_id)) {
            $selectedRuanganData = SarprasModel::getRuanganById((int)$ruangan_id);
        }

        extract([
            'laporan' => $laporanData,
            'isGrouped' => $isGrouped,
            'filter_ruangan' => $ruangan_id,
            'filter_kategori' => $kategori_id,
            'selectedRuanganData' => $selectedRuanganData,
            'kopSurat' => $kopSurat,
            'namaKepalaSarpras' => $namaKepalaSarpras,
            'niyKepalaSarpras' => $niyKepalaSarpras,
        ]);

        include BASE_PATH . '/modules/kelola-sarpras/views/laporan/cetak.php';
        exit;
    }

    public static function barangDetailDistribusiJson(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $barang = SarprasModel::getBarangById($id);
        
        if (!$barang) {
            Response::json(['status' => 'error', 'message' => 'Barang tidak ditemukan.']);
            return;
        }

        $barang['sisa'] = $barang['jumlah'] - ($barang['dipakai'] ?? 0);

        $db = Database::getInstance();
        $distribusi = $db->findAll("
            SELECT d.*, r.nama_ruangan, b.nama_bangunan 
            FROM sarpras_distribusi d
            JOIN sarpras_ruangan r ON d.ruangan_id = r.id
            LEFT JOIN sarpras_bangunan b ON r.bangunan_id = b.id
            WHERE d.barang_id = ?
        ", [$id]);

        $peminjaman = $db->findAll("
            SELECT p.*
            FROM sarpras_peminjaman p
            WHERE p.barang_id = ? AND p.status IN ('Menunggu', 'Dipinjam')
        ", [$id]);

        Response::json([
            'status' => 'success',
            'data' => [
                'barang' => $barang,
                'distribusi' => $distribusi,
                'peminjaman' => $peminjaman
            ]
        ]);
    }

    // ── KELOLA AKSES SARPRAS MOBILE (CHECKLIST AKUN) ──────────────────
    public static function aksesMobile(): void
    {
        if (!Auth::isSuperAdmin() && !RBAC::hasAnyPermission(['sarpras.dashboard', 'sarpras.referensi.view', 'sarpras.referensi.update'])) {
            Response::forbidden('Anda tidak memiliki izin untuk mengelola Akses Sarpras Mobile.');
            return;
        }

        require_once MODULES_PATH . '/mobile-sarpras/controllers/MobileSarprasAuthController.php';
        MobileSarprasAuthController::ensureAccessTable();

        $db = Database::getInstance();
        $allowedIds = MobileSarprasAuthController::getAllowedUserIds();
        $allowedMap = array_flip($allowedIds);

        $users = $db->findAll("
            SELECT
                u.id,
                u.username,
                u.full_name,
                u.email,
                u.is_active,
                u.pegawai_id,
                GROUP_CONCAT(DISTINCT r.name ORDER BY r.id ASC SEPARATOR ', ') AS role_names,
                GROUP_CONCAT(DISTINCT r.slug ORDER BY r.id ASC SEPARATOR ',') AS role_slugs,
                COALESCE(NULLIF(TRIM(p.nama), ''), u.full_name, u.username) AS display_name,
                COALESCE(
                    (
                        SELECT (mu.nama COLLATE utf8mb4_unicode_ci)
                        FROM pegawai_penugasan pp
                        INNER JOIN penugasan_grup pg ON pg.id = pp.grup_id AND pg.is_active = 1
                        INNER JOIN master_unit_tugas mu ON mu.id = pp.unit_tugas_id
                        WHERE pp.pegawai_id = COALESCE(u.pegawai_id, p.id) AND pp.status = 'Aktif'
                        ORDER BY pp.id DESC
                        LIMIT 1
                    ),
                    NULLIF(TRIM(p.unit_tugas), ''),
                    '-'
                ) AS unit_tugas,
                COALESCE(
                    (
                        SELECT (mj.nama COLLATE utf8mb4_unicode_ci)
                        FROM pegawai_penugasan pp
                        INNER JOIN penugasan_grup pg ON pg.id = pp.grup_id AND pg.is_active = 1
                        INNER JOIN master_jabatan mj ON mj.id = pp.jabatan_id
                        WHERE pp.pegawai_id = COALESCE(u.pegawai_id, p.id) AND pp.status = 'Aktif'
                        ORDER BY pp.id DESC
                        LIMIT 1
                    ),
                    NULLIF(TRIM(p.jabatan), ''),
                    '-'
                ) AS jabatan,
                p.foto
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            LEFT JOIN pegawai p ON (u.pegawai_id IS NOT NULL AND p.id = u.pegawai_id) OR (u.pegawai_id IS NULL AND p.user_id = u.id)
            WHERE u.is_active = 1
            GROUP BY u.id
            ORDER BY COALESCE(NULLIF(TRIM(p.nama), ''), u.full_name, u.username) ASC
        ");

        $unitList = [];
        $superAdminCount = 0;
        $checkedManualCount = 0;

        foreach ($users as &$u) {
            $uid = (int)$u['id'];
            $slugs = array_filter(array_map('trim', explode(',', (string)($u['role_slugs'] ?? ''))));
            $isSa = in_array('super_admin', $slugs, true);
            $isChecked = isset($allowedMap[$uid]);
            $u['is_super_admin'] = $isSa;
            $u['is_checked'] = $isChecked;
            $u['has_access'] = $isSa || $isChecked;

            if ($isSa) {
                $superAdminCount++;
            } elseif ($isChecked) {
                $checkedManualCount++;
            }

            $ut = trim((string)($u['unit_tugas'] ?? ''));
            if ($ut !== '' && $ut !== '-') {
                $unitList[$ut] = $ut;
            }
        }
        unset($u);
        ksort($unitList);

        self::view('akses_mobile', [
            'users'              => $users,
            'unitList'           => array_values($unitList),
            'totalUsers'         => count($users),
            'superAdminCount'    => $superAdminCount,
            'checkedManualCount' => $checkedManualCount,
            'totalWithAccess'    => $superAdminCount + $checkedManualCount,
        ], 'Akses Sarpras Mobile', [
            ['label' => 'Kelola Sarpras', 'url' => url('kelola-sarpras')],
            ['label' => 'Akses Sarpras Mobile'],
        ]);
    }

    public static function saveAksesMobile(): void
    {
        if (!Auth::isSuperAdmin() && !RBAC::hasAnyPermission(['sarpras.dashboard', 'sarpras.referensi.view', 'sarpras.referensi.update'])) {
            Response::forbidden('Anda tidak memiliki izin untuk mengubah Akses Sarpras Mobile.');
            return;
        }

        if (!CSRF::validate()) {
            $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
            header('Location: ' . url('kelola-sarpras/akses-mobile'));
            exit;
        }

        require_once MODULES_PATH . '/mobile-sarpras/controllers/MobileSarprasAuthController.php';

        try {
            $rawIds = $_POST['user_ids'] ?? [];
            if (!is_array($rawIds)) {
                $rawIds = [];
            }
            $savedCount = MobileSarprasAuthController::saveAllowedUserIds($rawIds, (int)Auth::id());
            $_SESSION['flash_success'] = "Akses Sarpras Mobile berhasil disimpan ({$savedCount} akun dicentang aktif). Menu Buka Sarpras Mobile pada Portal Mobile otomatis menyesuaikan.";
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = 'Gagal menyimpan Akses Sarpras Mobile: ' . $e->getMessage();
        }

        header('Location: ' . url('kelola-sarpras/akses-mobile'));
        exit;
    }
}

