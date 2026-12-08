<?php
/**
 * PenggajianController - Controller Modul Penggajian (Group Keuangan)
 * Portal BIP
 */

require_once BASE_PATH . '/modules/penggajian/models/PenggajianModel.php';

class PenggajianController
{
    public static function index(): void
    {
        PenggajianModel::init();

        $activeTab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($activeTab, ['dashboard', 'data', 'referensi'], true)) {
            $activeTab = 'dashboard';
        }

        // Enforce granular RBAC per tab & otomatis alihkan ke tab pertama yang diizinkan
        $tabPermMap = [
            'dashboard' => ['penggajian.dashboard'],
            'data'      => ['penggajian.data.view', 'penggajian.data.create', 'penggajian.data.update', 'penggajian.data.approve', 'penggajian.data.export'],
            'referensi' => ['penggajian.referensi.view', 'penggajian.referensi.create', 'penggajian.referensi.update'],
        ];
        if (!RBAC::hasAnyPermission($tabPermMap[$activeTab])) {
            $fallbackTab = null;
            foreach ($tabPermMap as $tKey => $perms) {
                if (RBAC::hasAnyPermission($perms)) {
                    $fallbackTab = $tKey;
                    break;
                }
            }
            if ($fallbackTab === null) {
                Response::forbidden('Anda tidak memiliki izin untuk mengakses tab Penggajian ini.');
                return;
            }
            $activeTab = $fallbackTab;
        }

        $units = PenggajianModel::getUnitsList();
        $basisOptions = PenggajianModel::basisOptions();
        $dashboardData = PenggajianModel::getDashboardData();
        $grupList = PenggajianModel::getGrupList();

        // Data Tab: Data Gaji (Grup + Detail Tarik Absen & Jurnal)
        $selectedGrupId = !empty($_GET['grup_id']) ? (int)$_GET['grup_id'] : (!empty($grupList[0]['id']) ? (int)$grupList[0]['id'] : 0);
        $selectedGrup = $selectedGrupId > 0 ? PenggajianModel::getGrupById($selectedGrupId) : null;
        if (!$selectedGrup && !empty($grupList[0])) {
            $selectedGrup = $grupList[0];
            $selectedGrupId = (int)$selectedGrup['id'];
        }

        $dataFilters = [
            'kategori'  => trim((string)($_GET['kategori'] ?? '')),
            'unit_nama' => trim((string)($_GET['unit_nama'] ?? '')),
            'search'    => trim((string)($_GET['search'] ?? '')),
        ];
        $detailList = ($activeTab === 'data' && $selectedGrupId > 0)
            ? PenggajianModel::getDetailListForGrup($selectedGrupId, $dataFilters)
            : [];

        // Referensi Tab: Jenis Gaji Default, Aturan Default Jenis/Jabatan & Pengaturan Gaji Per Pegawai
        $jenisList = PenggajianModel::getJenisList(false);
        $jenisPegawaiOptions = PenggajianModel::getJenisPegawaiOptions();
        $jabatanOptionsGrouped = PenggajianModel::getJabatanOptionsGrouped();
        $jabatanOptions = PenggajianModel::getJabatanList();
        $defaultAturanList = ($activeTab === 'referensi') ? PenggajianModel::getDefaultAturanList() : [];
        $refFilters = [
            'unit_nama' => trim((string)($_GET['ref_unit'] ?? '')),
            'kategori'  => trim((string)($_GET['ref_kategori'] ?? 'semua')),
            'search'    => trim((string)($_GET['ref_search'] ?? '')),
        ];
        $refPegawaiList = ($activeTab === 'referensi')
            ? PenggajianModel::getReferensiPegawaiSummary($refFilters['unit_nama'] ?: null, $refFilters['kategori'], $refFilters['search'] ?: null)
            : [];

        // Default periode saran untuk buat grup baru (tarik dari pengaturan absen/jurnal bila ada)
        $defaultPeriode = self::getDefaultPeriodeSuggestion();

        $pageTitle = 'Penggajian';
        $breadcrumbs = [
            ['label' => 'Keuangan', 'url' => url('dashboard')],
            ['label' => 'Penggajian', 'url' => url('penggajian')],
            ['label' => match ($activeTab) {
                'data'      => 'Data Gaji',
                'referensi' => 'Referensi Gaji',
                default     => 'Dashboard',
            }],
        ];
        $customSidebar = BASE_PATH . '/modules/penggajian/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/penggajian/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    private static function getDefaultPeriodeSuggestion(): array
    {
        $awal = date('Y-m-01');
        $akhir = date('Y-m-t');
        try {
            $db = Database::getInstance();
            $cfg = $db->find("SELECT periode_awal, periode_akhir FROM `absen_pegawai_pengaturan` WHERE id = 1 LIMIT 1");
            if ($cfg && !empty($cfg['periode_awal']) && !empty($cfg['periode_akhir'])) {
                $awal = $cfg['periode_awal'];
                $akhir = $cfg['periode_akhir'];
            }
        } catch (Throwable $e) {}
        return [
            'awal'  => $awal,
            'akhir' => $akhir,
            'bulan' => (int)date('n', strtotime($awal)),
            'tahun' => (int)date('Y', strtotime($awal)),
        ];
    }

    public static function storeGrup(): void
    {
        CSRF::validate();
        $redirectBase = url('penggajian?tab=data');
        try {
            $grupId = PenggajianModel::createGrup($_POST);
            $autoPull = !empty($_POST['auto_pull']);
            $msg = 'Grup penggajian berhasil dibuat.';
            if ($autoPull && $grupId > 0) {
                $res = PenggajianModel::pullAbsenAndJurnalIntoGrup($grupId);
                $msg .= " Data absen & jurnal berhasil ditarik ({$res['total']} pegawai: {$res['guru']} Guru, {$res['staff']} Support System).";
            }
            Response::redirect($redirectBase . '&grup_id=' . $grupId, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirectBase, 'Gagal membuat grup penggajian: ' . $e->getMessage(), 'error');
        }
    }

    public static function pullData(): void
    {
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('penggajian?tab=data' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));
        if ($grupId <= 0) {
            Response::redirect($redirect, 'Pilih grup penggajian terlebih dahulu.', 'error');
        }
        try {
            $res = PenggajianModel::pullAbsenAndJurnalIntoGrup($grupId);
            Response::redirect(
                $redirect,
                "Berhasil tarik data Absen & Jurnal ({$res['total']} pegawai: {$res['guru']} Guru dari Jurnal Guru, {$res['staff']} Support System dari Jurnal Staff) & menghitung gaji.",
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menarik data absen & jurnal: ' . $e->getMessage(), 'error');
        }
    }

    public static function recalculate(): void
    {
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('penggajian?tab=data' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));
        if ($grupId <= 0) {
            Response::redirect($redirect, 'Grup penggajian tidak valid.', 'error');
        }
        try {
            $cnt = PenggajianModel::recalculateGrup($grupId);
            Response::redirect($redirect, "Berhasil menghitung ulang gaji untuk {$cnt} pegawai sesuai Referensi Gaji terbaru.", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menghitung ulang gaji: ' . $e->getMessage(), 'error');
        }
    }

    public static function updateGrupStatus(): void
    {
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'draft'));
        $redirect = url('penggajian?tab=data' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));
        if ($grupId > 0 && PenggajianModel::updateGrupStatus($grupId, $status)) {
            Response::redirect($redirect, 'Status grup penggajian berhasil diubah menjadi ' . strtoupper($status) . '.', 'success');
        }
        Response::redirect($redirect, 'Gagal memperbarui status grup penggajian.', 'error');
    }

    public static function deleteGrup(): void
    {
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('penggajian?tab=data');
        if ($grupId > 0) {
            try {
                PenggajianModel::deleteGrup($grupId);
                Response::redirect($redirect, 'Grup penggajian berhasil dihapus.', 'success');
            } catch (Throwable $e) {
                Response::redirect($redirect . '&grup_id=' . $grupId, $e->getMessage(), 'error');
            }
        }
        Response::redirect($redirect, 'ID grup tidak valid.', 'error');
    }

    public static function storeDetail(): void
    {
        CSRF::validate();
        $detailId = (int)($_POST['detail_id'] ?? 0);
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('penggajian?tab=data' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));

        if ($detailId <= 0) {
            Response::redirect($redirect, 'Data rincian gaji tidak ditemukan.', 'error');
        }
        try {
            PenggajianModel::saveDetailManual($detailId, $_POST);
            Response::redirect($redirect, 'Rincian gaji pegawai berhasil diperbarui.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal memperbarui rincian gaji: ' . $e->getMessage(), 'error');
        }
    }

    public static function togglePayStatus(): void
    {
        CSRF::validate();
        $detailId = (int)($_POST['detail_id'] ?? 0);
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('penggajian?tab=data' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));
        $next = PenggajianModel::toggleDetailPayStatus($detailId);
        if ($next !== null) {
            Response::redirect($redirect, 'Status bayar diperbarui: ' . ($next === 'sudah' ? 'Sudah Dibayar' : 'Belum Dibayar') . '.', 'success');
        }
        Response::redirect($redirect, 'Data pegawai tidak ditemukan.', 'error');
    }

    public static function storeJenis(): void
    {
        CSRF::validate();
        $redirect = url('penggajian?tab=referensi');
        try {
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            PenggajianModel::saveJenis($_POST, $id);
            Response::redirect($redirect, $id ? 'Jenis komponen gaji diperbarui.' : 'Jenis komponen gaji baru ditambahkan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan jenis gaji: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteJenis(): void
    {
        $redirect = url('penggajian?tab=referensi');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid. Silakan muat ulang halaman.', 'error');
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                PenggajianModel::deleteJenis($id);
                Response::redirect($redirect, 'Jenis komponen gaji berhasil dihapus.', 'success');
            } catch (Throwable $e) {
                Response::redirect($redirect, 'Gagal menghapus komponen gaji: ' . $e->getMessage(), 'error');
            }
        }
        Response::redirect($redirect, 'ID komponen tidak valid.', 'error');
    }

    public static function storeDefaultAturan(): void
    {
        CSRF::validate();
        $redirect = url('penggajian?tab=referensi');
        try {
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            PenggajianModel::saveDefaultAturan($_POST, $id);
            Response::redirect($redirect, 'Aturan gaji default berdasarkan Jenis Pegawai / Jabatan berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan aturan default: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteDefaultAturan(): void
    {
        CSRF::validate();
        $id = (int)($_POST['id'] ?? 0);
        $redirect = url('penggajian?tab=referensi');
        if ($id > 0) {
            PenggajianModel::deleteDefaultAturan($id);
            Response::redirect($redirect, 'Aturan default berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'ID aturan tidak valid.', 'error');
    }

    public static function storeBatchAturanJabatan(): void
    {
        CSRF::validate();
        $redirect = url('penggajian?tab=referensi');
        try {
            $jabatan = trim((string)($_POST['jabatan'] ?? ''));
            $jenisPegawai = trim((string)($_POST['jenis_pegawai'] ?? 'semua')) ?: 'semua';
            $komponen = $_POST['komponen'] ?? [];
            $saved = PenggajianModel::saveBatchAturanJabatan($jabatan, $jenisPegawai, is_array($komponen) ? $komponen : []);
            $lblJab = $jabatan !== '' ? $jabatan : 'Semua Jabatan';
            Response::redirect($redirect, "Tarif gaji untuk jabatan \"{$lblJab}\" berhasil disimpan ({$saved} komponen aktif).", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan tarif jabatan: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteAturanJabatan(): void
    {
        CSRF::validate();
        $redirect = url('penggajian?tab=referensi');
        $jabatan = trim((string)($_POST['jabatan'] ?? ''));
        $jenisPegawai = trim((string)($_POST['jenis_pegawai'] ?? 'semua')) ?: 'semua';
        try {
            PenggajianModel::deleteAturanByJabatan($jenisPegawai, $jabatan);
            $lblJab = $jabatan !== '' ? $jabatan : 'Semua Jabatan';
            Response::redirect($redirect, "Seluruh tarif jabatan \"{$lblJab}\" berhasil dihapus.", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menghapus tarif jabatan: ' . $e->getMessage(), 'error');
        }
    }

    public static function resetPegawaiKomponen(): void
    {
        CSRF::validate();
        $pegawaiId = (int)($_POST['pegawai_id'] ?? 0);
        $qSuffix = '';
        foreach (['ref_unit', 'ref_kategori', 'ref_search'] as $k) {
            if (!empty($_POST[$k])) {
                $qSuffix .= '&' . $k . '=' . urlencode((string)$_POST[$k]);
            }
        }
        $redirect = url('penggajian?tab=referensi' . $qSuffix);
        if ($pegawaiId > 0) {
            PenggajianModel::resetPegawaiKomponenToDefault($pegawaiId);
            Response::redirect($redirect, 'Gaji pegawai dikembalikan mengikuti tarif jabatan melekat secara otomatis.', 'success');
        }
        Response::redirect($redirect, 'Pegawai tidak valid.', 'error');
    }

    public static function apiPegawaiKomponen(int $pegawaiId): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $res = PenggajianModel::getPegawaiKomponenDetail($pegawaiId);
        if (empty($res)) {
            echo json_encode(['success' => false, 'message' => 'Pegawai tidak ditemukan.']);
            exit;
        }
        echo json_encode(['success' => true] + $res);
        exit;
    }

    public static function storePegawaiKomponen(): void
    {
        CSRF::validate();
        $pegawaiId = (int)($_POST['pegawai_id'] ?? 0);
        $qSuffix = '';
        foreach (['ref_unit', 'ref_kategori', 'ref_search'] as $k) {
            if (!empty($_POST[$k])) {
                $qSuffix .= '&' . $k . '=' . urlencode((string)$_POST[$k]);
            }
        }
        $redirect = url('penggajian?tab=referensi' . $qSuffix);
        if ($pegawaiId <= 0) {
            Response::redirect($redirect, 'Pegawai tidak valid.', 'error');
        }
        try {
            $items = $_POST['komponen'] ?? [];
            PenggajianModel::savePegawaiKomponen($pegawaiId, is_array($items) ? $items : []);
            Response::redirect($redirect, 'Referensi gaji pegawai berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan referensi gaji pegawai: ' . $e->getMessage(), 'error');
        }
    }

    public static function applyDefaultBulk(): void
    {
        CSRF::validate();
        $unit = trim((string)($_POST['unit_filter'] ?? ''));
        $kat = trim((string)($_POST['kategori_filter'] ?? 'semua'));
        $overwrite = !empty($_POST['overwrite']);
        $redirect = url('penggajian?tab=referensi');
        try {
            $count = PenggajianModel::applyDefaultKomponenBulk($unit !== '' ? $unit : null, $kat, $overwrite);
            Response::redirect($redirect, "Nominal default berhasil diterapkan ke {$count} pegawai.", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menerapkan default massal: ' . $e->getMessage(), 'error');
        }
    }

    public static function cetakSlip(int $detailId): void
    {
        $detail = PenggajianModel::getDetailById($detailId);
        if (!$detail) {
            http_response_code(404);
            echo 'Data slip gaji tidak ditemukan.';
            exit;
        }
        $bendaharaYayasan = PenggajianModel::getBendaharaYayasan();
        include BASE_PATH . '/modules/penggajian/views/slip.php';
    }

    public static function cetakRekap(int $grupId): void
    {
        $grup = PenggajianModel::getGrupById($grupId);
        if (!$grup) {
            http_response_code(404);
            echo 'Grup penggajian tidak ditemukan.';
            exit;
        }
        $filters = [
            'kategori'  => trim((string)($_GET['kategori'] ?? '')),
            'unit_nama' => trim((string)($_GET['unit_nama'] ?? '')),
            'search'    => trim((string)($_GET['search'] ?? '')),
        ];
        $detailList = PenggajianModel::getDetailListForGrup($grupId, $filters);
        include BASE_PATH . '/modules/penggajian/views/cetak_rekap.php';
    }

    public static function exportCsv(): void
    {
        $grupId = (int)($_GET['grup_id'] ?? 0);
        $grup = $grupId > 0 ? PenggajianModel::getGrupById($grupId) : null;
        if (!$grup) {
            Response::redirect(url('penggajian?tab=data'), 'Pilih grup penggajian untuk diexport.', 'error');
        }
        $rows = PenggajianModel::getDetailListForGrup($grupId, [
            'kategori'  => trim((string)($_GET['kategori'] ?? '')),
            'unit_nama' => trim((string)($_GET['unit_nama'] ?? '')),
            'search'    => trim((string)($_GET['search'] ?? '')),
        ]);

        $headers = [
            'No', 'Nama Pegawai', 'NIY', 'Bank', 'No. Rekening BSI', 'Jabatan', 'Unit', 'Jenis Pegawai',
            'Hari Kerja', 'Hadir', 'Tepat Waktu', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Alpa',
            'Jurnal Guru (Sesi PIC)', 'Jurnal Guru (Kelas/Mapel PIC)', 'Jurnal Guru (JP)', 'Jurnal Support System (Sesi)', 'Jurnal Support System (Selesai)', 'Jurnal Support System (%)',
            'Total Pendapatan', 'Total Potongan', 'Penyesuaian', 'Gaji Bersih', 'Status Bayar'
        ];
        $exportRows = [];
        foreach ($rows as $idx => $r) {
            $exportRows[] = [
                $idx + 1,
                (string)$r['nama_pegawai'],
                (string)($r['niy'] ?: '-'),
                (string)(!empty($r['nama_bank']) ? $r['nama_bank'] : 'BSI (Bank Syariah Indonesia)'),
                (string)(!empty($r['no_rekening']) ? $r['no_rekening'] : '-'),
                (string)($r['jabatan'] ?: '-'),
                (string)($r['unit_tugas'] ?: '-'),
                $r['kategori_pegawai'] === 'guru' ? 'GURU' : 'SUPPORT SYSTEM',
                (int)$r['hari_kerja'],
                (int)$r['hadir'],
                (int)$r['hadir_tepat_waktu'],
                (int)$r['terlambat'],
                (int)$r['izin'],
                (int)$r['sakit'],
                (int)$r['cuti'],
                (int)$r['alpa'],
                (int)$r['jurnal_guru_sesi'],
                (int)($r['jurnal_guru_pic'] ?? 0),
                (int)$r['jurnal_guru_jp'],
                (int)$r['jurnal_staff_sesi'],
                (int)$r['jurnal_staff_selesai'],
                round((float)($r['jurnal_staff_persen'] ?? 0), 1),
                (float)$r['total_pendapatan'],
                (float)$r['total_potongan'],
                (float)$r['penyesuaian_lain'],
                (float)$r['gaji_bersih'],
                strtoupper((string)$r['status_bayar']),
            ];
        }
        $filename = 'penggajian_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $grup['kode_grup']) . '.xlsx';
        ExcelHelper::exportExcel($filename, $headers, $exportRows, 'Rekap Penggajian');
    }
}
