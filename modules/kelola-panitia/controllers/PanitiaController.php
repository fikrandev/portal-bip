<?php
/**
 * PanitiaController - Controller Modul Kelola Panitia & SK Panitia (Group: Administrasi)
 * Terintegrasi otomatis dengan Modul Penggajian selama masa aktif panitia (tanggal_mulai s.d. tanggal_selesai).
 */

require_once MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php';

class PanitiaController
{
    private static function resolveAccess(): array
    {
        $isSuper = class_exists('Auth') && Auth::isSuperAdmin();
        return [
            'is_super'   => $isSuper,
            'can_view'   => $isSuper || RBAC::hasAnyPermission(['panitia.view', 'panitia.create', 'panitia.update', 'panitia.delete', 'panitia.cetak']),
            'can_create' => $isSuper || RBAC::hasPermission('panitia.create'),
            'can_update' => $isSuper || RBAC::hasPermission('panitia.update'),
            'can_delete' => $isSuper || RBAC::hasPermission('panitia.delete'),
            'can_cetak'  => $isSuper || RBAC::hasAnyPermission(['panitia.cetak', 'panitia.view']),
        ];
    }

    public static function index(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mengakses Modul Kelola Panitia.');
            return;
        }

        $tab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($tab, ['dashboard', 'daftar', 'template', 'sk', 'sinkron'], true)) {
            $tab = 'dashboard';
        }

        $unitScope = PanitiaModel::getUnitRbacScope();
        $isUnitRestricted = !empty($unitScope['restricted']);
        $lockedUnit = $unitScope['locked_unit'] ?? null;
        $units = PanitiaModel::getUnitsList();
        $filters = [
            'unit'   => $lockedUnit ?: trim((string)($_GET['unit'] ?? '')),
            'status' => trim((string)($_GET['status'] ?? '')),
            'search' => trim((string)($_GET['search'] ?? '')),
        ];

        $stats = PanitiaModel::getDashboardStats();
        $panitiaList = PanitiaModel::getPanitiaList($filters);

        $selectedPanitiaId = !empty($_GET['panitia_id']) ? (int)$_GET['panitia_id'] : 0;
        if ($selectedPanitiaId > 0) {
            $checkSel = PanitiaModel::getPanitiaById($selectedPanitiaId);
            if (!$checkSel || !PanitiaModel::canAccessUnit((string)$checkSel['unit'])) {
                $selectedPanitiaId = 0;
            }
        }
        if ($selectedPanitiaId <= 0 && !empty($panitiaList)) {
            $selectedPanitiaId = (int)$panitiaList[0]['id'];
        }
        $selectedPanitia = $selectedPanitiaId > 0 ? PanitiaModel::getPanitiaById($selectedPanitiaId) : null;
        $selectedGroupedAnggota = $selectedPanitia ? PanitiaModel::groupAnggotaForTable($selectedPanitia['anggota'] ?? []) : [];
        $divisiTemplates = PanitiaModel::getDivisiTemplates(false);
        $activeDivisiTemplates = array_values(array_filter($divisiTemplates, static fn($t) => (int)($t['is_active'] ?? 1) === 1));
        $pegawaiOptions = PanitiaModel::getActivePegawaiOptions();
        if ($isUnitRestricted && !empty($pegawaiOptions)) {
            $allowedLow = array_map(static fn($u) => strtolower(trim((string)$u)), $unitScope['units']);
            usort($pegawaiOptions, static function ($a, $b) use ($allowedLow) {
                $aIn = in_array(strtolower(trim((string)($a['unit_efektif'] ?? ''))), $allowedLow, true) ? 0 : 1;
                $bIn = in_array(strtolower(trim((string)($b['unit_efektif'] ?? ''))), $allowedLow, true) ? 0 : 1;
                return $aIn !== $bIn ? ($aIn <=> $bIn) : strcmp((string)$a['nama_tampil'], (string)$b['nama_tampil']);
            });
        }

        // Preview sinkronisasi penggajian berdasarkan rentang periode
        $syncStart = trim((string)($_GET['sync_start'] ?? date('Y-m-01')));
        $syncEnd   = trim((string)($_GET['sync_end'] ?? date('Y-m-t')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $syncStart)) $syncStart = date('Y-m-01');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $syncEnd)) $syncEnd = date('Y-m-t');
        $syncMap = PanitiaModel::getActiveInsentifMapForPeriod($syncStart, $syncEnd);
        $syncRows = [];
        $syncTotalNominal = 0.0;
        foreach ($syncMap as $pid => $items) {
            $subTot = 0.0;
            foreach ($items as $it) {
                $subTot += (float)$it['insentif'];
            }
            $syncTotalNominal += $subTot;
            $syncRows[] = [
                'pegawai_id' => $pid,
                'nama'       => $items[0]['nama_tampil'] ?? '-',
                'niy'        => $items[0]['niy'] ?? '-',
                'items'      => $items,
                'total'      => $subTot,
            ];
        }
        usort($syncRows, static fn($a, $b) => strcmp($a['nama'], $b['nama']));

        $defaultUnitForNew = $lockedUnit ?: ($isUnitRestricted ? ($units[0] ?? 'Yayasan') : ($filters['unit'] ?: 'Yayasan'));
        $defaultSkInfo  = PanitiaModel::getNextSkInfoFromPersuratan($defaultUnitForNew, date('Y-m-d'));
        $defaultNomorSk = $defaultSkInfo['nomor_sk'];
        $defaultSkTexts = PanitiaModel::defaultSkTexts('', $defaultUnitForNew);

        $pageTitle = 'Kelola Panitia';
        $breadcrumbs = [
            ['label' => 'Administrasi', 'url' => url('dashboard')],
            ['label' => 'Kelola Panitia', 'url' => url('kelola-panitia')],
            ['label' => match ($tab) {
                'daftar'   => 'Daftar & Anggota Panitia',
                'template' => 'Template Tugas Divisi',
                'sk'       => 'SK Panitia',
                'sinkron'  => 'Sinkronisasi Penggajian',
                default    => 'Dashboard Panitia',
            }],
        ];
        $customSidebar = MODULES_PATH . '/kelola-panitia/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-panitia/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storePanitia(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        $isEdit = !empty($_POST['id']);
        if (($isEdit && !$access['can_update']) || (!$isEdit && !$access['can_create'])) {
            Response::forbidden('Anda tidak memiliki izin menyimpan data kepanitiaan.');
            return;
        }
        CSRF::validate();

        $returnTab = trim((string)($_POST['return_tab'] ?? 'daftar')) ?: 'daftar';
        try {
            if ($isEdit) {
                $existingPan = PanitiaModel::getPanitiaById((int)$_POST['id']);
                if (!$existingPan || !PanitiaModel::canAccessUnit((string)$existingPan['unit'])) {
                    Response::forbidden('Anda tidak memiliki izin mengubah kepanitiaan dari unit lain.');
                    return;
                }
            }
            $id = PanitiaModel::savePanitia($_POST, Auth::id());

            // Simpan susunan divisi & multi-pegawai awal apabila diisi langsung saat membuat panitia
            $addedInitCount = 0;
            if (!empty($_POST['init_rows']) && is_array($_POST['init_rows'])) {
                $ord = 1;
                foreach ($_POST['init_rows'] as $row) {
                    if (!is_array($row)) continue;
                    $pids = [];
                    if (!empty($row['pegawai_ids']) && is_array($row['pegawai_ids'])) {
                        foreach ($row['pegawai_ids'] as $rp) {
                            $pv = (int)$rp;
                            if ($pv > 0) $pids[] = $pv;
                        }
                    }
                    if (empty($pids)) continue;
                    $addedInitCount += PanitiaModel::saveAnggota([
                        'panitia_id'      => $id,
                        'pegawai_ids'     => $pids,
                        'seksi'           => trim((string)($row['seksi'] ?? '')),
                        'jabatan_panitia' => trim((string)($row['jabatan_panitia'] ?? 'Anggota')) ?: 'Anggota',
                        'peran_divisi'    => trim((string)($row['peran_divisi'] ?? '')),
                        'uraian_tugas'    => trim((string)($row['uraian_tugas'] ?? '')),
                        'insentif'        => $row['insentif'] ?? 0,
                        'urutan'          => $ord++,
                        'is_active'       => 1,
                    ]);
                }
            }

            $msg = $isEdit
                ? 'Data Kepanitiaan & SK Panitia berhasil diperbarui.'
                : ($addedInitCount > 0
                    ? "Kepanitiaan baru berhasil dibuat beserta {$addedInitCount} personil susunan panitia."
                    : 'Kepanitiaan baru berhasil dibuat. Silakan tambahkan susunan anggota dan tugasnya.');
            Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab) . '&panitia_id=' . $id), $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab)), 'Gagal menyimpan panitia: ' . $e->getMessage(), 'error');
        }
    }

    public static function toggleStatus(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengubah status panitia.');
            return;
        }
        CSRF::validate();

        $id = (int)($_POST['id'] ?? 0);
        $nextStatus = trim((string)($_POST['status'] ?? 'aktif'));
        $returnTab = trim((string)($_POST['return_tab'] ?? 'daftar')) ?: 'daftar';

        $existingPan = PanitiaModel::getPanitiaById($id);
        if (!$existingPan || !PanitiaModel::canAccessUnit((string)$existingPan['unit'])) {
            Response::forbidden('Anda tidak memiliki izin mengubah kepanitiaan dari unit lain.');
            return;
        }

        if (PanitiaModel::updateStatus($id, $nextStatus)) {
            $lbl = match ($nextStatus) {
                'aktif'    => 'diaktifkan kembali (tersinkron ke Penggajian selama rentang tanggal berlaku)',
                'selesai'  => 'ditandai Selesai (insentif tidak lagi ditarik ke periode penggajian berikutnya)',
                default    => 'dinonaktifkan (insentif dihentikan dari sinkronisasi Penggajian)',
            };
            Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab) . '&panitia_id=' . $id), "Status kepanitiaan berhasil {$lbl}.", 'success');
        }
        Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab)), 'Gagal mengubah status kepanitiaan.', 'error');
    }

    public static function deletePanitia(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete']) {
            Response::forbidden('Anda tidak memiliki izin menghapus kepanitiaan.');
            return;
        }
        CSRF::validate();

        $id = (int)($_POST['id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'daftar')) ?: 'daftar';
        $existingPan = PanitiaModel::getPanitiaById($id);
        if ($existingPan && !PanitiaModel::canAccessUnit((string)$existingPan['unit'])) {
            Response::forbidden('Anda tidak memiliki izin menghapus kepanitiaan dari unit lain.');
            return;
        }
        if (PanitiaModel::deletePanitia($id)) {
            Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab)), 'Data kepanitiaan beserta seluruh anggotanya berhasil dihapus.', 'success');
        }
        Response::redirect(url('kelola-panitia?tab=' . urlencode($returnTab)), 'Data kepanitiaan tidak ditemukan.', 'error');
    }

    public static function storeAnggota(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengelola anggota panitia.');
            return;
        }
        CSRF::validate();

        $panitiaId = (int)($_POST['panitia_id'] ?? 0);
        $existingPan = PanitiaModel::getPanitiaById($panitiaId);
        if (!$existingPan || !PanitiaModel::canAccessUnit((string)$existingPan['unit'])) {
            Response::forbidden('Anda tidak memiliki izin mengelola anggota kepanitiaan dari unit lain.');
            return;
        }
        $redirect = url('kelola-panitia?tab=daftar&panitia_id=' . $panitiaId);
        try {
            $isEdit = !empty($_POST['id']);
            $savedCount = PanitiaModel::saveAnggota($_POST);
            $msg = $isEdit
                ? 'Data anggota, tugas & insentif panitia berhasil diperbarui.'
                : ($savedCount > 1
                    ? "{$savedCount} pegawai berhasil ditambahkan sekaligus ke jabatan panitia."
                    : 'Anggota panitia berhasil ditambahkan.');
            Response::redirect($redirect, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan anggota panitia: ' . $e->getMessage(), 'error');
        }
    }

    public static function storeTemplate(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengelola template tugas divisi panitia.');
            return;
        }
        CSRF::validate();
        $redirect = url('kelola-panitia?tab=template');
        try {
            $isEdit = !empty($_POST['id']);
            PanitiaModel::saveDivisiTemplate($_POST);
            Response::redirect($redirect, $isEdit ? 'Template tugas divisi berhasil diperbarui.' : 'Template tugas divisi baru berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan template divisi: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteTemplate(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus template tugas divisi.');
            return;
        }
        CSRF::validate();
        $id = (int)($_POST['id'] ?? 0);
        PanitiaModel::deleteDivisiTemplate($id);
        Response::redirect(url('kelola-panitia?tab=template'), 'Template divisi berhasil dihapus.', 'success');
    }

    public static function deleteAnggota(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus anggota panitia.');
            return;
        }
        CSRF::validate();

        $id = (int)($_POST['id'] ?? 0);
        $panitiaId = (int)($_POST['panitia_id'] ?? 0);
        $existingPan = PanitiaModel::getPanitiaById($panitiaId);
        if ($existingPan && !PanitiaModel::canAccessUnit((string)$existingPan['unit'])) {
            Response::forbidden('Anda tidak memiliki izin menghapus anggota kepanitiaan dari unit lain.');
            return;
        }
        PanitiaModel::deleteAnggota($id);
        Response::redirect(url('kelola-panitia?tab=daftar&panitia_id=' . $panitiaId), 'Anggota berhasil dihapus dari susunan panitia.', 'success');
    }

    /**
     * Sinkronisasi langsung Insentif Panitia aktif ke Grup Penggajian berstatus draft
     */
    public static function syncPenggajian(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            Response::forbidden('Anda tidak memiliki izin menjalankan sinkronisasi penggajian.');
            return;
        }
        CSRF::validate();

        $grupId = (int)($_POST['grup_id'] ?? 0);
        $syncStart = trim((string)($_POST['sync_start'] ?? date('Y-m-01')));
        $syncEnd   = trim((string)($_POST['sync_end'] ?? date('Y-m-t')));
        $redirect = url('kelola-panitia?tab=sinkron&sync_start=' . urlencode($syncStart) . '&sync_end=' . urlencode($syncEnd));

        try {
            $penggajianModelPath = MODULES_PATH . '/penggajian/models/PenggajianModel.php';
            if (!is_file($penggajianModelPath)) {
                throw new RuntimeException('Modul Penggajian tidak ditemukan.');
            }
            require_once $penggajianModelPath;
            PenggajianModel::init();

            if ($grupId > 0) {
                $updated = PenggajianModel::recalculateGrup($grupId);
                Response::redirect($redirect, "Sinkronisasi berhasil! {$updated} rincian gaji pada grup penggajian terpilih telah dihitung ulang termasuk Insentif Panitia aktif.", 'success');
            }

            $drafts = Database::getInstance()->findAll("SELECT id FROM `penggajian_grup` WHERE `status` = 'draft'");
            if (empty($drafts)) {
                Response::redirect($redirect, 'Tidak ada Grup Penggajian berstatus Draft saat ini. Buat grup di menu Penggajian, lalu klik Tarik Data — Insentif Panitia aktif akan masuk otomatis.', 'warning');
            }
            $totalUpdated = 0;
            foreach ($drafts as $dr) {
                $totalUpdated += PenggajianModel::recalculateGrup((int)$dr['id']);
            }
            Response::redirect($redirect, "Sinkronisasi selesai untuk " . count($drafts) . " grup penggajian draft ({$totalUpdated} rincian pegawai diperbarui dengan Insentif Panitia aktif).", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal sinkronisasi ke Penggajian: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Cetak Surat Keputusan (SK) Panitia Resmi (Format F4 + Kop Surat + Lampiran Susunan Panitia)
     */
    public static function cetakSk(int $id): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_cetak']) {
            Response::forbidden('Anda tidak memiliki izin mencetak SK Panitia.');
            return;
        }
        $panitia = PanitiaModel::getPanitiaById($id);
        if (!$panitia) {
            Response::redirect(url('kelola-panitia?tab=sk'), 'Data SK Panitia tidak ditemukan.', 'error');
            return;
        }
        if (!PanitiaModel::canAccessUnit((string)$panitia['unit'])) {
            Response::forbidden('Anda tidak memiliki izin mencetak SK Panitia unit lain.');
            return;
        }
        $showInsentif = !empty($_GET['insentif']);
        $settings = [];
        try {
            $rows = Database::getInstance()->findAll("SELECT setting_key, setting_value FROM `settings`");
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {}

        include MODULES_PATH . '/kelola-panitia/views/cetak_sk.php';
        exit;
    }

    /**
     * Export Susunan Panitia & Nominal Insentif ke Excel (.xlsx)
     */
    public static function exportExcel(int $id): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        if (!$access['can_cetak']) {
            Response::forbidden('Anda tidak memiliki izin export data panitia.');
            return;
        }
        $panitia = PanitiaModel::getPanitiaById($id);
        if (!$panitia) {
            Response::redirect(url('kelola-panitia?tab=daftar'), 'Data panitia tidak ditemukan.', 'error');
            return;
        }
        if (!PanitiaModel::canAccessUnit((string)$panitia['unit'])) {
            Response::forbidden('Anda tidak memiliki izin export panitia unit lain.');
            return;
        }

        $headers = ['No', 'Nama Pegawai', 'NIY', 'Unit Penugasan', 'Divisi / Seksi', 'Jabatan Panitia', 'Uraian Tugas', 'Insentif (Rp)', 'Status', 'Nomor SK', 'Masa Berlaku'];
        $rows = [];
        $masaBerlaku = PanitiaModel::formatTanggalIndo($panitia['tanggal_mulai']) . ' s.d. ' . PanitiaModel::formatTanggalIndo($panitia['tanggal_selesai']);
        foreach (($panitia['anggota'] ?? []) as $idx => $a) {
            $g = trim((string)($a['gelar'] ?? ''));
            $namaFull = trim((string)$a['nama_pegawai'] . ($g !== '' && stripos((string)$a['nama_pegawai'], $g) === false ? ', ' . $g : ''));
            $tugas = trim((string)($a['uraian_tugas'] ?? ''));
            if ($tugas === '' && !empty($a['seksi'])) {
                $tugas = (string)(PanitiaModel::resolveTugasFromTemplate($a['seksi'], (string)$a['jabatan_panitia'], (string)($a['peran_divisi'] ?? '')) ?? '');
            }
            $rows[] = [
                $idx + 1,
                $namaFull,
                $a['niy'] ?: '-',
                $a['unit_pegawai'] ?: '-',
                $a['seksi'] ?: '-',
                $a['jabatan_panitia'] ?: 'Anggota',
                $tugas ?: '-',
                (float)$a['insentif'],
                (int)$a['is_active'] === 1 ? 'Aktif' : 'Nonaktif',
                $panitia['nomor_sk'] ?: '-',
                $masaBerlaku,
            ];
        }
        $safe = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string)$panitia['nama_panitia']);
        ExcelHelper::exportExcel('panitia_' . $safe . '.xlsx', $headers, $rows, 'Susunan Panitia');
    }

    /**
     * API JSON: Ambil Nomor SK berikutnya + Penandatangan otomatis sesuai urutan Surat Keluar
     * Persuratan Sekolah (PAUD/SD/SMP/SMA) atau Persuratan Yayasan (Yayasan/Semua Unit)
     */
    public static function apiNextNomorSk(): void
    {
        PanitiaModel::init();
        $access = self::resolveAccess();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$access['can_view']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }

        $unitScope = PanitiaModel::getUnitRbacScope();
        $reqUnit = trim((string)($_GET['unit'] ?? 'Yayasan')) ?: 'Yayasan';
        if (!empty($unitScope['locked_unit'])) {
            $unit = $unitScope['locked_unit'];
        } elseif (!empty($unitScope['restricted']) && !PanitiaModel::canAccessUnit($reqUnit)) {
            $unit = $unitScope['units'][0] ?? 'Yayasan';
        } else {
            $unit = $reqUnit;
        }
        $tanggal = trim((string)($_GET['tanggal'] ?? date('Y-m-d')));
        $info = PanitiaModel::getNextSkInfoFromPersuratan($unit, $tanggal);
        echo json_encode(['success' => true] + $info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
