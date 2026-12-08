<?php
/**
 * BukuNilaiController - Fitur Buku Nilai Per Kelas (Administrasi Pembelajaran)
 * Portal BIP
 */

require_once BASE_PATH . '/modules/kelola-perangkat-pembelajaran/models/PerangkatModel.php';
require_once BASE_PATH . '/modules/kelola-perangkat-pembelajaran/models/BukuNilaiModel.php';

class BukuNilaiController
{
    private static function resolveContext(): array
    {
        BukuNilaiModel::ensureSchema();

        $taList = PerangkatModel::getTahunAkademikList();
        $activeTa = 0;
        $activeTaObj = null;
        foreach ($taList as $ta) {
            if (!empty($ta['is_active'])) {
                $activeTa = (int)$ta['id'];
                $activeTaObj = $ta;
                break;
            }
        }
        if ($activeTa === 0 && !empty($taList)) {
            $activeTa = (int)$taList[0]['id'];
            $activeTaObj = $taList[0];
        }

        $filterTa = isset($_GET['ta']) && $_GET['ta'] !== '' ? (int)$_GET['ta'] : $activeTa;
        $selectedTaObj = $activeTaObj;
        foreach ($taList as $ta) {
            if ((int)$ta['id'] === $filterTa) {
                $selectedTaObj = $ta;
                break;
            }
        }

        $defaultSem = (!empty($selectedTaObj['semester']) && in_array($selectedTaObj['semester'], ['Ganjil', 'Genap'], true))
            ? $selectedTaObj['semester']
            : ((int)date('n') >= 7 ? 'Ganjil' : 'Genap');
        $filterSemester = isset($_GET['semester']) && in_array($_GET['semester'], ['Ganjil', 'Genap'], true)
            ? $_GET['semester']
            : $defaultSem;

        $isPersonal = class_exists('Auth') && Auth::isPersonalScope();
        $loggedInGuru = PerangkatModel::getLoggedInGuru();
        $guruOptions = BukuNilaiModel::getGuruOptions();

        if ($isPersonal) {
            $filterGuruId = (int)(Auth::personalPegawaiId() ?: ($loggedInGuru['id'] ?? 0));
        } else {
            if (isset($_GET['guru_id'])) {
                $filterGuruId = $_GET['guru_id'] !== '' ? (int)$_GET['guru_id'] : 0;
            } else {
                // Default: jika akun login terhubung ke guru yang mengampu kelas, tampilkan kelasnya; kalau admin umum tampilkan semua
                $loggedId = (int)($loggedInGuru['id'] ?? 0);
                $hasOwnClasses = false;
                if ($loggedId > 0) {
                    foreach ($guruOptions as $go) {
                        if ((int)$go['id'] === $loggedId && (int)($go['jml_kelas_ajar'] ?? 0) > 0) {
                            $hasOwnClasses = true;
                            break;
                        }
                    }
                }
                $filterGuruId = $hasOwnClasses ? $loggedId : 0;
            }
        }

        $filterUnit = isset($_GET['unit']) && $_GET['unit'] !== '' ? trim((string)$_GET['unit']) : '';

        // Ambil Tab Kelas yang diampu (untuk akun personal, kunci ketat ke guru login; bila belum terhubung pegawai, jangan tampilkan kelas guru lain)
        $loggedUserId = class_exists('Auth') ? (int)(Auth::id() ?? 0) : 0;
        if ($isPersonal && $filterGuruId <= 0) {
            $kelasTabs = [];
        } else {
            $kelasTabs = BukuNilaiModel::getKelasDiampuTabs(
                $filterGuruId > 0 ? $filterGuruId : null,
                $filterTa > 0 ? $filterTa : null,
                $filterSemester,
                $filterUnit,
                $isPersonal ? ($loggedUserId > 0 ? $loggedUserId : null) : null
            );
        }

        // Tentukan Tab Kelas aktif & Mapel aktif
        $reqKelasNorm = BukuNilaiModel::normalizeKelasName($_GET['kelas'] ?? '');
        $activeTab = null;
        if ($reqKelasNorm !== '') {
            foreach ($kelasTabs as $tab) {
                if ($tab['kelas_norm'] === $reqKelasNorm) {
                    $activeTab = $tab;
                    break;
                }
            }
        }
        if ($activeTab === null && !empty($kelasTabs)) {
            $activeTab = $kelasTabs[0];
        }

        $activeMapelObj = null;
        if ($activeTab !== null && !empty($activeTab['mapels'])) {
            $reqMapelNorm = BukuNilaiModel::normalizeMapel($_GET['mapel'] ?? '');
            if ($reqMapelNorm !== '') {
                foreach ($activeTab['mapels'] as $mp) {
                    if ($mp['mapel_norm'] === $reqMapelNorm) {
                        $activeMapelObj = $mp;
                        break;
                    }
                }
            }
            if ($activeMapelObj === null) {
                $activeMapelObj = $activeTab['mapels'][0];
            }
        }

        $tpData = ['columns' => [], 'match_mode' => 'none', 'rpp_count' => 0];
        $siswaList = [];
        $savedData = ['kkm' => 75, 'scores' => [], 'rekap' => []];
        $rowsWithSummary = [];
        $kpi = [
            'total_siswa' => 0,
            'total_tp'    => 0,
            'rata_kelas'  => null,
            'tuntas_cnt'  => 0,
            'dinilai_cnt' => 0,
            'tuntas_pct'  => 0,
        ];

        if ($activeTab !== null && $activeMapelObj !== null) {
            $effectiveGuruId = $filterGuruId > 0 ? $filterGuruId : (!empty($activeMapelObj['guru_id']) ? (int)$activeMapelObj['guru_id'] : null);
            $tpData = BukuNilaiModel::getTpColumnsFromRpp(
                $activeTab['nama_kelas'],
                $activeMapelObj['mata_pelajaran'],
                $filterTa > 0 ? $filterTa : null,
                $filterSemester,
                $effectiveGuruId,
                $activeTab['unit'],
                $isPersonal,
                $isPersonal && $loggedUserId > 0 ? $loggedUserId : null
            );
            $siswaList = BukuNilaiModel::getSiswaByKelas($activeTab['nama_kelas'], $activeTab['unit']);
            $savedData = BukuNilaiModel::getSavedGradesData(
                $filterTa,
                $filterSemester,
                $activeTab['nama_kelas'],
                $activeMapelObj['mata_pelajaran']
            );

            $sumAkhir = 0.0;
            $cntAkhir = 0;
            $tuntasCnt = 0;

            foreach ($siswaList as $s) {
                $sid = (int)$s['id'];
                $sScores = $savedData['scores'][$sid] ?? [];
                $sRekap = $savedData['rekap'][$sid] ?? ['nilai_sts' => null, 'nilai_sas' => null, 'catatan' => ''];
                $summary = BukuNilaiModel::computeStudentSummary(
                    $tpData['columns'],
                    $sScores,
                    $sRekap['nilai_sts'],
                    $sRekap['nilai_sas'],
                    $savedData['kkm']
                );
                if ($summary['nilai_akhir'] !== null) {
                    $sumAkhir += $summary['nilai_akhir'];
                    $cntAkhir++;
                    if ($summary['tuntas']) {
                        $tuntasCnt++;
                    }
                }
                $rowsWithSummary[] = [
                    'siswa'   => $s,
                    'scores'  => $sScores,
                    'rekap'   => $sRekap,
                    'summary' => $summary,
                ];
            }

            $kpi = [
                'total_siswa' => count($siswaList),
                'total_tp'    => count($tpData['columns']),
                'rata_kelas'  => $cntAkhir > 0 ? round($sumAkhir / $cntAkhir, 1) : null,
                'tuntas_cnt'  => $tuntasCnt,
                'dinilai_cnt' => $cntAkhir,
                'tuntas_pct'  => $cntAkhir > 0 ? round(($tuntasCnt / $cntAkhir) * 100, 1) : 0,
            ];
        }

        return [
            'ta_list'          => $taList,
            'selected_ta'      => $selectedTaObj,
            'filter_ta'        => $filterTa,
            'filter_semester'  => $filterSemester,
            'filter_guru_id'   => $filterGuruId,
            'filter_unit'      => $filterUnit,
            'is_personal'      => $isPersonal,
            'guru_options'     => $guruOptions,
            'unit_list'        => PerangkatModel::getUnitList(),
            'kelas_tabs'       => $kelasTabs,
            'active_tab'       => $activeTab,
            'active_mapel'     => $activeMapelObj,
            'tp_columns'       => $tpData['columns'],
            'tp_match_mode'    => $tpData['match_mode'],
            'rpp_count'        => $tpData['rpp_count'],
            'kkm'              => $savedData['kkm'],
            'student_rows'     => $rowsWithSummary,
            'kpi'              => $kpi,
            'can_edit'         => RBAC::hasPermission('perangkat.rpp.update') || RBAC::hasPermission('perangkat.rpp.create'),
        ];
    }

    public static function index(): void
    {
        $ctx = self::resolveContext();
        extract($ctx);

        $pageTitle = 'Buku Nilai Per Kelas';
        $breadcrumbs = [
            ['label' => 'Perangkat Pembelajaran', 'url' => url('kelola-perangkat-pembelajaran')],
            ['label' => 'Buku Nilai Per Kelas'],
        ];
        $customSidebar = BASE_PATH . '/modules/kelola-perangkat-pembelajaran/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/kelola-perangkat-pembelajaran/views/buku_nilai/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function save(): void
    {
        $ta = (int)($_POST['tahun_akademik_id'] ?? 0);
        $semester = (($_POST['semester'] ?? 'Ganjil') === 'Genap') ? 'Genap' : 'Ganjil';
        $guruId = isset($_POST['filter_guru_id']) && $_POST['filter_guru_id'] !== '' ? (int)$_POST['filter_guru_id'] : 0;
        $unit = trim((string)($_POST['filter_unit'] ?? ''));
        $kelas = trim((string)($_POST['nama_kelas'] ?? ''));
        $mapel = trim((string)($_POST['mata_pelajaran'] ?? ''));

        $qs = http_build_query(array_filter([
            'ta'       => $ta ?: null,
            'semester' => $semester,
            'guru_id'  => $guruId ?: null,
            'unit'     => $unit !== '' ? $unit : null,
            'kelas'    => $kelas,
            'mapel'    => $mapel,
        ], static fn($v) => $v !== null && $v !== ''));
        $redirect = url('kelola-perangkat-pembelajaran/buku-nilai' . ($qs !== '' ? '?' . $qs : ''));

        if (!CSRF::validate()) {
            Response::withError($redirect, 'Token keamanan tidak valid. Silakan muat ulang halaman.');
            return;
        }

        try {
            $userId = class_exists('Auth') ? (int)(Auth::id() ?? 0) : null;
            $postData = $_POST;
            if (class_exists('Auth') && Auth::isPersonalScope()) {
                $loggedGuru = PerangkatModel::getLoggedInGuru();
                $ownGuruId = (int)(Auth::personalPegawaiId() ?: ($loggedGuru['id'] ?? 0));
                if ($ownGuruId > 0) {
                    $postData['guru_id'] = $ownGuruId;
                }
            }
            $res = BukuNilaiModel::saveNilaiBatch($postData, $userId ?: null);
            Response::withSuccess(
                $redirect,
                "Buku Nilai kelas {$kelas} ({$mapel}) berhasil disimpan ({$res['saved_scores']} nilai TP tercatat, KKTP/KKM: {$res['kkm']})."
            );
        } catch (Throwable $e) {
            Response::withError($redirect, 'Gagal menyimpan Buku Nilai: ' . $e->getMessage());
        }
    }

    public static function cetak(): void
    {
        $ctx = self::resolveContext();
        extract($ctx);
        include BASE_PATH . '/modules/kelola-perangkat-pembelajaran/views/buku_nilai/cetak.php';
        exit;
    }

    public static function export(): void
    {
        $ctx = self::resolveContext();
        $activeTab = $ctx['active_tab'];
        $activeMapel = $ctx['active_mapel'];
        if (!$activeTab || !$activeMapel) {
            Response::withError(url('kelola-perangkat-pembelajaran/buku-nilai'), 'Pilih kelas dan mata pelajaran terlebih dahulu untuk export.');
            return;
        }

        $headers = ['No', 'NIS / NISN', 'Nama Siswa', 'L/P'];
        foreach ($ctx['tp_columns'] as $col) {
            $headers[] = $col['tp_kode'] . ' - ' . mb_substr($col['tp_label'], 0, 45);
        }
        $headers[] = 'Rata-Rata TP';
        $headers[] = 'STS';
        $headers[] = 'SAS';
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Predikat';
        $headers[] = 'Status (KKM ' . $ctx['kkm'] . ')';
        $headers[] = 'Catatan';

        $rows = [];
        foreach ($ctx['student_rows'] as $i => $row) {
            $s = $row['siswa'];
            $line = [
                $i + 1,
                (string)($s['nis'] ?: ($s['nisn'] ?: '-')),
                (string)$s['nama_siswa'],
                (string)($s['jenis_kelamin'] ?: '-'),
            ];
            foreach ($ctx['tp_columns'] as $col) {
                $v = $row['scores'][$col['col_key']] ?? null;
                $line[] = $v !== null ? (float)$v : '';
            }
            $sum = $row['summary'];
            $line[] = $sum['avg_tp'] !== null ? (float)$sum['avg_tp'] : '';
            $line[] = $row['rekap']['nilai_sts'] !== null ? (float)$row['rekap']['nilai_sts'] : '';
            $line[] = $row['rekap']['nilai_sas'] !== null ? (float)$row['rekap']['nilai_sas'] : '';
            $line[] = $sum['nilai_akhir'] !== null ? (float)$sum['nilai_akhir'] : '';
            $line[] = $sum['predikat'];
            $line[] = $sum['tuntas'] === null ? '-' : ($sum['tuntas'] ? 'Tuntas' : 'Belum Tuntas');
            $line[] = (string)$row['rekap']['catatan'];
            $rows[] = $line;
        }

        $safeSlug = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $activeTab['nama_kelas'] . '_' . $activeMapel['mata_pelajaran']);
        ExcelHelper::exportExcel('buku_nilai_' . trim($safeSlug, '_') . '.xlsx', $headers, $rows, 'Buku Nilai');
    }
}
