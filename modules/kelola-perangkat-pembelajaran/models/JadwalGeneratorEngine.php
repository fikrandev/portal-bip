<?php
/**
 * Jadwal Generator Engine - Portal BIP
 * Intelligent Constraint-Satisfaction Timetable Generation Engine
 * Guarantees zero teacher & class collisions with block scheduling heuristics
 */

class JadwalGeneratorEngine
{
    private Database $db;
    private int $grupId;
    private array $options;

    public function __construct(int $grupId, array $options = [])
    {
        $this->db = Database::getInstance();
        $this->grupId = $grupId;
        $this->options = array_merge([
            'penugasan_grup_id' => null,
            'max_block_length' => 2, // Max consecutive JP per session (usually 2 JP or 3 JP)
            'allow_saturday' => true,
            'clear_existing' => true
        ], $options);
    }

    /**
     * Inisialisasi / Generate Default Slot Waktu Murni KBM (Tanpa Hardcoded Upacara/Istirahat)
     * Slot dihitung presisi mulai dari jamMulai sampai jamSelesai (default 16:00) dengan selang durasiJp per jam pelajaran
     */
    public function inisialisasiSlotWaktuDefault(string $unit = 'SD', int $durasiJp = 35, string $jamMulai = '07:00:00', string $jamSelesai = '16:00:00'): array
    {
        $pdo = $this->db->getConnection();
        
        // Hapus seluruh slot waktu lama untuk grup ini agar bersih dan ter-update
        $pdo->prepare("DELETE FROM jadwal_slot_waktu WHERE grup_id = ?")->execute([$this->grupId]);

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($this->options['allow_saturday']) {
            $days[] = 'Sabtu';
        }

        $targetEndTime = strtotime($jamSelesai);

        foreach ($days as $day) {
            $order = 1;
            $cur = strtotime($jamMulai);
            $j = 1;

            // Generate slot hingga mencapai jam selesai (16:00)
            while (($cur + ($durasiJp * 60)) <= ($targetEndTime + 60)) {
                $start = date('H:i:s', $cur);
                $cur += ($durasiJp * 60);
                $end = date('H:i:s', $cur);
                $this->insertSlot($day, $j, $start, $end, 'kbm', "Jam Ke-{$j}", $order++, $unit);
                $j++;
            }
        }

        // Update unit pada jadwal_grup
        $pdo->prepare("UPDATE jadwal_grup SET jenjang = ? WHERE id = ?")->execute([$unit, $this->grupId]);

        // Catat ke pengaturan JP
        $pdo->prepare("
            INSERT INTO jadwal_pengaturan_jp (grup_id, jenjang, durasi_jp_menit, jam_mulai_kbm, hari_aktif)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                jenjang = VALUES(jenjang),
                durasi_jp_menit = VALUES(durasi_jp_menit),
                jam_mulai_kbm = VALUES(jam_mulai_kbm),
                hari_aktif = VALUES(hari_aktif)
        ")->execute([$this->grupId, $unit, $durasiJp, $jamMulai, implode(',', $days)]);

        return $this->db->findAll("SELECT * FROM jadwal_slot_waktu WHERE grup_id = ? ORDER BY urutan ASC", [$this->grupId]);
    }

    /**
     * Sinkronisasi & Re-generate Slot Waktu Harian Berdasarkan Agenda Khusus
     * Menyisipkan agenda khusus (Upacara, Istirahat, Sholat) tepat di posisinya (chronological)
     * dan otomatis menggeser/men-generate ulang slot KBM 30 mnt secara berurutan sampai jam 16:00
     */
    public function sinkronisasiSlotHarian(string $hari): array
    {
        $pdo = $this->db->getConnection();

        // 1. Ambil info grup & pengaturan JP
        $grup = $this->db->find("SELECT * FROM jadwal_grup WHERE id = ?", [$this->grupId]);
        $pengaturan = $this->db->find("SELECT * FROM jadwal_pengaturan_jp WHERE grup_id = ? ORDER BY id DESC LIMIT 1", [$this->grupId]);
        
        $unit = $grup['jenjang'] ?? 'SD';
        $durasiJp = intval($pengaturan['durasi_jp_menit'] ?? 30);
        $jamMulaiKbm = $pengaturan['jam_mulai_kbm'] ?? '07:00:00';
        $jamSelesaiKbm = '16:00:00';

        // 2. Ambil semua agenda non-KBM khusus yang sudah ada di hari ini
        $agendaKhusus = $this->db->findAll("
            SELECT * FROM jadwal_slot_waktu 
            WHERE grup_id = ? AND hari = ? AND jenis_slot != 'kbm'
            ORDER BY jam_mulai ASC
        ", [$this->grupId, $hari]);

        // 3. Hapus seluruh slot pada hari ini untuk di-susun ulang
        $pdo->prepare("DELETE FROM jadwal_slot_waktu WHERE grup_id = ? AND hari = ?")->execute([$this->grupId, $hari]);

        // 4. Generate ulang timeline dari jamMulaiKbm s.d. jamSelesaiKbm
        $curTime = strtotime($jamMulaiKbm);
        $endTime = strtotime($jamSelesaiKbm);
        $durasiSec = $durasiJp * 60;
        $order = 1;
        $kbmCounter = 1;

        $agendaIdx = 0;
        $totalAgenda = count($agendaKhusus);

        while ($curTime < $endTime) {
            // Cek apakah ada agenda khusus di waktu saat ini atau mendatang
            if ($agendaIdx < $totalAgenda) {
                $ag = $agendaKhusus[$agendaIdx];
                $agStart = strtotime($ag['jam_mulai']);
                $agEnd = strtotime($ag['jam_selesai']);

                // Jika waktu saat ini sudah mencapai atau berada di dalam jam agenda khusus
                if ($curTime >= $agStart && $curTime < $agEnd) {
                    $this->insertSlot(
                        $hari, 
                        0, 
                        $ag['jam_mulai'], 
                        $ag['jam_selesai'], 
                        $ag['jenis_slot'], 
                        $ag['label_slot'], 
                        $order++, 
                        $unit
                    );
                    $curTime = $agEnd;
                    $agendaIdx++;
                    continue;
                }

                // Jika agenda khusus akan mulai sebelum 1 slot KBM standar selesai
                if ($agStart > $curTime && ($curTime + $durasiSec) > $agStart) {
                    $selisih = $agStart - $curTime;
                    // Jika selisih waktu memadai (>= 20 mnt), buat slot KBM penyesuaian
                    if ($selisih >= (20 * 60)) {
                        $start = date('H:i:s', $curTime);
                        $end = date('H:i:s', $agStart);
                        $this->insertSlot($hari, $kbmCounter, $start, $end, 'kbm', "Jam Ke-{$kbmCounter}", $order++, $unit);
                        $kbmCounter++;
                        $curTime = $agStart;
                        continue;
                    } else {
                        // Jika selisih terlalu mepet, langsung mulai agenda khusus
                        $this->insertSlot(
                            $hari, 
                            0, 
                            $ag['jam_mulai'], 
                            $ag['jam_selesai'], 
                            $ag['jenis_slot'], 
                            $ag['label_slot'], 
                            $order++, 
                            $unit
                        );
                        $curTime = $agEnd;
                        $agendaIdx++;
                        continue;
                    }
                }
            }

            // Generate Slot KBM normal (30/35 mnt)
            $start = date('H:i:s', $curTime);
            $nextTime = $curTime + $durasiSec;
            if ($nextTime > ($endTime + 60)) {
                break;
            }
            $end = date('H:i:s', $nextTime);

            $this->insertSlot($hari, $kbmCounter, $start, $end, 'kbm', "Jam Ke-{$kbmCounter}", $order++, $unit);
            $kbmCounter++;
            $curTime = $nextTime;
        }

        return $this->db->findAll("
            SELECT * FROM jadwal_slot_waktu 
            WHERE grup_id = ? AND hari = ? 
            ORDER BY jam_mulai ASC, urutan ASC
        ", [$this->grupId, $hari]);
    }

    private function insertSlot($hari, $jamKe, $jamMulai, $jamSelesai, $jenis, $label, $urutan, $unit)
    {
        $sql = "
            INSERT INTO jadwal_slot_waktu (grup_id, jenjang, hari, jam_ke, jam_mulai, jam_selesai, jenis_slot, label_slot, urutan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $this->db->getConnection()->prepare($sql)->execute([
            $this->grupId, $unit, $hari, $jamKe, $jamMulai, $jamSelesai, $jenis, $label, $urutan
        ]);
    }

    /**
     * Eksekusi Auto-Generator Jadwal Cerdas Bebas Bentrok & Anti-Pecah Blok
     */
    public function generate(): array
    {
        $startTime = microtime(true);

        // Ambil info grup jadwal untuk mengetahui Unit
        $grupInfo = $this->db->find("SELECT * FROM jadwal_grup WHERE id = ?", [$this->grupId]);
        $targetUnit = $grupInfo['jenjang'] ?? 'SD';

        // 1. Ambil SELURUH slot waktu (termasuk istirahat/upacara/sholat) agar generator tidak menabrak batas istirahat
        $allSlots = $this->db->findAll("
            SELECT * FROM jadwal_slot_waktu
            WHERE grup_id = ?
            ORDER BY FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jam_mulai ASC, urutan ASC
        ", [$this->grupId]);

        $hasKbm = false;
        foreach ($allSlots as $s) {
            if ($s['jenis_slot'] === 'kbm' && (int)$s['jam_ke'] > 0) {
                $hasKbm = true;
                break;
            }
        }

        if (!$hasKbm) {
            $durasiDefault = ($targetUnit === 'SMP') ? 40 : (($targetUnit === 'SMA') ? 45 : (($targetUnit === 'PAUD') ? 30 : 35));
            $this->inisialisasiSlotWaktuDefault($targetUnit, $durasiDefault, '07:15:00');
            $allSlots = $this->db->findAll("
                SELECT * FROM jadwal_slot_waktu
                WHERE grup_id = ?
                ORDER BY FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jam_mulai ASC, urutan ASC
            ", [$this->grupId]);
        }

        // Bangun struktur slot KBM + segmen kontinyu (dipisahkan oleh istirahat/upacara/non-KBM)
        $allowSaturday = !empty($this->options['allow_saturday']);
        $slotData = $this->buildSlotStructure($allSlots, $allowSaturday);
        $slotLookup = $slotData['slotLookup'];
        $slotSegments = $slotData['slotSegments'];
        $segmentJps = $slotData['segmentJps'];
        $days = $slotData['days'];
        $maxJpPerDay = $slotData['maxJpPerDay'];
        $maxSegmentLen = $slotData['maxSegmentLen'];

        if (empty($days)) {
            return [
                'success' => false,
                'message' => 'Tidak ada slot KBM aktif yang tersedia untuk di-generate.',
                'total_scheduled_slots' => 0
            ];
        }

        // 2. Ambil daftar kelas yang valid dari DATA SISWA berdasarkan Unit
        $siswaClasses = [];
        if ($targetUnit === 'SEMUA') {
            $siswaClassRows = $this->db->findAll("SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas != ''");
        } else {
            $siswaClassRows = $this->db->findAll("SELECT DISTINCT kelas FROM siswa WHERE jenjang = ? AND kelas IS NOT NULL AND kelas != ''", [$targetUnit]);
        }
        foreach ($siswaClassRows as $sc) {
            $rawK = trim($sc['kelas']);
            $siswaClasses[] = strtolower($rawK);
            $siswaClasses[] = strtolower("kelas " . $rawK);
        }

        // 3. Ambil data Penugasan Mengajar
        $wherePenugasan = '1=1';
        $paramsPenugasan = [];
        if (!empty($this->options['penugasan_grup_id'])) {
            $wherePenugasan .= ' AND m.grup_id = ?';
            $paramsPenugasan[] = $this->options['penugasan_grup_id'];
        }

        $rawTeachingData = $this->db->findAll("
            SELECT 
                m.id as penugasan_mengajar_id,
                m.pegawai_id,
                p.nama as nama_guru,
                m.mata_pelajaran,
                m.nama_kelas,
                m.kelas_id,
                m.jumlah_jp
            FROM pegawai_penugasan_mengajar m
            JOIN pegawai p ON m.pegawai_id = p.id
            WHERE {$wherePenugasan} AND m.jumlah_jp > 0 AND m.nama_kelas IS NOT NULL AND m.nama_kelas != ''
            ORDER BY m.jumlah_jp DESC, m.nama_kelas ASC
        ", $paramsPenugasan);

        $teachingData = [];
        if (!empty($siswaClasses)) {
            foreach ($rawTeachingData as $item) {
                $namaKelasClean = strtolower(trim($item['nama_kelas']));
                if (in_array($namaKelasClean, $siswaClasses, true)) {
                    $teachingData[] = $item;
                }
            }
            if (empty($teachingData) && !empty($rawTeachingData)) {
                $teachingData = $rawTeachingData;
            }
        } else {
            $teachingData = $rawTeachingData;
        }

        if (empty($teachingData)) {
            return [
                'success' => false,
                'message' => 'Tidak ada data penugasan mengajar guru yang ditemukan pada sistem penugasan.',
                'total_scheduled_slots' => 0
            ];
        }

        // 4. Pecah Penugasan menjadi Blok Pelajaran sesuai max_block_length (maksimal 3 JP agar tidak pernah 4 JP mapel sama dalam 1 hari)
        $maxBlockOpt = max(2, min(3, (int)($this->options['max_block_length'] ?? 2)));
        $effectiveMaxBlock = min($maxBlockOpt, max(2, $maxSegmentLen));
        $decomposed = $this->buildLessonBlocks($teachingData, $effectiveMaxBlock, $days);
        $baseBlocks = $decomposed['blocks'];
        $classes = $decomposed['classes'];
        $teachers = $decomposed['teachers'];
        $teacherTotalJp = $decomposed['teacherTotalJp'];
        $kelasTotalJp = $decomposed['kelasTotalJp'];
        $guruMapelTotalJp = $decomposed['guruMapelTotalJp'];
        $kelasMapelTotalJp = $decomposed['kelasMapelTotalJp'];
        $overlappingJps = $slotData['overlappingJps'];

        // 5. Jalankan Multi-Attempt Solver untuk mendapatkan penjadwalan paling optimal
        //    (0 bentrok guru/kelas, 0 kelas>=4JP mapel sama/hari, 0 guru>=4JP mapel sama/hari bila matematis memungkinkan)
        $bestSolution = null;
        $maxAttempts = 20;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $sol = $this->runSolveAttempt(
                $baseBlocks,
                $days,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $teacherTotalJp,
                $kelasTotalJp,
                $guruMapelTotalJp,
                $kelasMapelTotalJp,
                $attempt
            );

            if ($bestSolution === null || $sol['penalty'] < $bestSolution['penalty']) {
                $bestSolution = $sol;
            }

            // Jika sudah sempurna (0 unplaced, 0 split, 0 pelanggaran >=4JP, 0 duplikat hari sama), hentikan lebih cepat
            if (
                $sol['unplaced_count'] === 0 &&
                $sol['split_count'] === 0 &&
                $sol['kelas_mapel_ge4_count'] === 0 &&
                $sol['guru_mapel_ge4_excess'] === 0 &&
                $sol['same_day_dup_count'] === 0
            ) {
                break;
            }
            if ((microtime(true) - $startTime) > 3.5) {
                break;
            }
        }

        $scheduledItems = $bestSolution['scheduledItems'] ?? [];
        $unplacedCount = (int)($bestSolution['unplaced_count'] ?? 0);
        $splitCount = (int)($bestSolution['split_count'] ?? 0);
        $sameDayDupCount = (int)($bestSolution['same_day_dup_count'] ?? 0);

        // 6. Audit Integritas 100% Sebelum Simpan (Verifikasi 0 Bentrok Guru & 0 Bentrok Kelas + Audit >= 4 JP/Hari)
        $audit = $this->verifyScheduleIntegrity($scheduledItems);
        if ($audit['guru_conflicts'] > 0 || $audit['kelas_conflicts'] > 0) {
            return [
                'success' => false,
                'message' => "Audit integritas mendeteksi konflik ({$audit['guru_conflicts']} guru, {$audit['kelas_conflicts']} kelas). Penyimpanan dibatalkan agar jadwal tetap 100% bebas bentrok.",
                'total_scheduled_slots' => 0,
                'is_conflict_free' => false,
            ];
        }

        // 7. Simpan hasil komputasi ke database `jadwal_pelajaran` dalam transaksi atomik
        $pdo = $this->db->getConnection();
        $startedTx = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTx = true;
            }

            if ($this->options['clear_existing']) {
                $pdo->prepare("DELETE FROM jadwal_pelajaran WHERE grup_id = ?")->execute([$this->grupId]);
            }

            $insertSql = "
                INSERT INTO jadwal_pelajaran (
                    grup_id, slot_waktu_id, hari, jam_ke, jam_mulai, jam_selesai,
                    kelas_id, nama_kelas, jenjang, pegawai_id, nama_guru, mata_pelajaran,
                    penugasan_mengajar_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $pdo->prepare($insertSql);

            foreach ($scheduledItems as $item) {
                $stmt->execute([
                    $item['grup_id'],
                    $item['slot_waktu_id'],
                    $item['hari'],
                    $item['jam_ke'],
                    $item['jam_mulai'],
                    $item['jam_selesai'],
                    $item['kelas_id'],
                    $item['nama_kelas'],
                    $item['jenjang'],
                    $item['pegawai_id'],
                    $item['nama_guru'],
                    $item['mata_pelajaran'],
                    $item['penugasan_mengajar_id']
                ]);
            }

            $totalSlots = count($scheduledItems);
            $totalClasses = count($classes);
            $pdo->prepare("UPDATE jadwal_grup SET total_kelas = ?, total_slot_terisi = ? WHERE id = ?")
                ->execute([$totalClasses, $totalSlots, $this->grupId]);

            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $executionTime = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'success'                  => true,
            'message'                  => "Berhasil men-generate jadwal pelajaran secara otomatis dengan 0 bentrok!",
            'total_scheduled_slots'    => $totalSlots,
            'total_classes'            => $totalClasses,
            'total_teachers'           => count($teachers),
            'unplaced_count'           => $unplacedCount,
            'split_count'              => $splitCount,
            'same_day_duplicate_count' => $sameDayDupCount,
            'kelas_mapel_ge4_count'    => $audit['kelas_mapel_ge4_count'],
            'guru_mapel_ge4_count'     => $audit['guru_mapel_ge4_count'],
            'guru_conflicts'           => $audit['guru_conflicts'],
            'kelas_conflicts'          => $audit['kelas_conflicts'],
            'execution_time_ms'        => $executionTime,
            'is_conflict_free'         => ($audit['guru_conflicts'] === 0 && $audit['kelas_conflicts'] === 0)
        ];
    }

    /**
     * Bangun struktur slot KBM per hari beserta segmentasi (terpisah oleh istirahat/upacara/non-KBM)
     */
    private function buildSlotStructure(array $allSlots, bool $allowSaturday): array
    {
        $slotLookup = [];
        $slotSegments = [];
        $segmentJps = [];
        $days = [];
        $maxJpPerDay = [];
        $maxSegmentLen = 0;

        $curSegIdx = [];
        $segHasKbm = [];

        foreach ($allSlots as $slot) {
            $h = $slot['hari'];
            if (!$allowSaturday && strcasecmp($h, 'Sabtu') === 0) {
                continue;
            }

            if (!isset($curSegIdx[$h])) {
                $curSegIdx[$h] = 0;
                $segHasKbm[$h] = false;
            }

            $isKbm = ($slot['jenis_slot'] === 'kbm' && (int)$slot['jam_ke'] > 0);
            if (!$isKbm) {
                if ($segHasKbm[$h]) {
                    $curSegIdx[$h]++;
                    $segHasKbm[$h] = false;
                }
                continue;
            }

            $jk = (int)$slot['jam_ke'];
            $segId = $curSegIdx[$h];
            $segHasKbm[$h] = true;

            $slotLookup[$h][$jk] = $slot;
            $slotSegments[$h][$jk] = $segId;
            $segmentJps[$h][$segId][] = $jk;

            if (!in_array($h, $days, true)) {
                $days[] = $h;
            }
            $maxJpPerDay[$h] = max($maxJpPerDay[$h] ?? 0, $jk);
            $maxSegmentLen = max($maxSegmentLen, count($segmentJps[$h][$segId]));
        }

        // Deteksi pasangan jam_ke yang rentang waktunya tumpang tindih pada hari yang sama
        $overlappingJps = [];
        foreach ($slotLookup as $h => $jpsMap) {
            $keys = array_keys($jpsMap);
            foreach ($keys as $jkA) {
                $overlappingJps[$h][$jkA] = [$jkA];
                $sA = strtotime((string)$jpsMap[$jkA]['jam_mulai']);
                $eA = strtotime((string)$jpsMap[$jkA]['jam_selesai']);
                if ($sA === false || $eA === false) continue;
                foreach ($keys as $jkB) {
                    if ($jkA === $jkB) continue;
                    $sB = strtotime((string)$jpsMap[$jkB]['jam_mulai']);
                    $eB = strtotime((string)$jpsMap[$jkB]['jam_selesai']);
                    if ($sB !== false && $eB !== false && $sA < $eB && $sB < $eA) {
                        $overlappingJps[$h][$jkA][] = $jkB;
                    }
                }
            }
        }

        return [
            'slotLookup'     => $slotLookup,
            'slotSegments'   => $slotSegments,
            'segmentJps'     => $segmentJps,
            'overlappingJps' => $overlappingJps,
            'days'           => $days,
            'maxJpPerDay'    => $maxJpPerDay,
            'maxSegmentLen'  => $maxSegmentLen
        ];
    }

    private function normKey(string $s): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($s)));
    }

    /**
     * Audit integritas 100%: cek bentrok guru (slot & rentang waktu), bentrok kelas, serta hitung pelanggaran >= 4 JP mapel sama dalam 1 hari
     */
    private function verifyScheduleIntegrity(array $scheduledItems): array
    {
        $guruSlots = [];
        $kelasSlots = [];
        $guruDayIntervals = [];
        $kelasDayIntervals = [];
        $kelasMapelDay = [];
        $guruMapelDay = [];

        $guruConflicts = 0;
        $kelasConflicts = 0;

        foreach ($scheduledItems as $it) {
            $day = (string)$it['hari'];
            $jk = (int)$it['jam_ke'];
            $gid = (int)$it['pegawai_id'];
            $kKey = $this->normKey((string)$it['nama_kelas']);
            $mKey = $this->normKey((string)$it['mata_pelajaran']);
            $sTs = strtotime((string)$it['jam_mulai']);
            $eTs = strtotime((string)$it['jam_selesai']);

            if (isset($guruSlots[$gid][$day][$jk])) {
                $guruConflicts++;
            } else {
                $guruSlots[$gid][$day][$jk] = true;
                if ($sTs !== false && $eTs !== false) {
                    foreach (($guruDayIntervals[$gid][$day] ?? []) as $iv) {
                        if ($sTs < $iv[1] && $iv[0] < $eTs) {
                            $guruConflicts++;
                            break;
                        }
                    }
                    $guruDayIntervals[$gid][$day][] = [$sTs, $eTs];
                }
            }

            if (isset($kelasSlots[$kKey][$day][$jk])) {
                $kelasConflicts++;
            } else {
                $kelasSlots[$kKey][$day][$jk] = true;
                if ($sTs !== false && $eTs !== false) {
                    foreach (($kelasDayIntervals[$kKey][$day] ?? []) as $iv) {
                        if ($sTs < $iv[1] && $iv[0] < $eTs) {
                            $kelasConflicts++;
                            break;
                        }
                    }
                    $kelasDayIntervals[$kKey][$day][] = [$sTs, $eTs];
                }
            }

            $kelasMapelDay[$kKey][$day][$mKey] = ($kelasMapelDay[$kKey][$day][$mKey] ?? 0) + 1;
            $guruMapelDay[$gid][$day][$mKey] = ($guruMapelDay[$gid][$day][$mKey] ?? 0) + 1;
        }

        $kelasMapelGe4 = 0;
        foreach ($kelasMapelDay as $dayMap) {
            foreach ($dayMap as $mMap) {
                foreach ($mMap as $cnt) {
                    if ($cnt >= 4) $kelasMapelGe4++;
                }
            }
        }

        $guruMapelGe4 = 0;
        foreach ($guruMapelDay as $dayMap) {
            foreach ($dayMap as $mMap) {
                foreach ($mMap as $cnt) {
                    if ($cnt >= 4) $guruMapelGe4++;
                }
            }
        }

        return [
            'guru_conflicts'        => $guruConflicts,
            'kelas_conflicts'       => $kelasConflicts,
            'kelas_mapel_ge4_count' => $kelasMapelGe4,
            'guru_mapel_ge4_count'  => $guruMapelGe4,
        ];
    }

    /**
     * Pecah penugasan mengajar menjadi blok-blok JP sesuai aturan sesi & jumlah hari (maksimal 3 JP/blok agar tidak 4 JP mapel sama dalam 1 hari)
     */
    private function buildLessonBlocks(array $teachingData, int $effectiveMaxBlock, array $days): array
    {
        $blocks = [];
        $classes = [];
        $teachers = [];
        $teacherTotalJp = [];
        $kelasTotalJp = [];
        $guruMapelTotalJp = [];
        $kelasMapelTotalJp = [];
        $uid = 1;
        $numDays = max(1, count($days));
        $effectiveMaxBlock = max(2, min(3, $effectiveMaxBlock));

        foreach ($teachingData as $item) {
            $kelas = trim((string)$item['nama_kelas']);
            $kelasKey = $this->normKey($kelas);
            $mapel = trim((string)$item['mata_pelajaran']);
            $mapelKey = $this->normKey($mapel);
            $guruId = (int)$item['pegawai_id'];
            $jpTotal = (int)$item['jumlah_jp'];

            if (!in_array($kelas, $classes, true)) $classes[] = $kelas;
            if (!in_array($guruId, $teachers, true)) $teachers[] = $guruId;
            $teacherTotalJp[$guruId] = ($teacherTotalJp[$guruId] ?? 0) + $jpTotal;
            $kelasTotalJp[$kelasKey] = ($kelasTotalJp[$kelasKey] ?? 0) + $jpTotal;
            $guruMapelTotalJp[$guruId][$mapelKey] = ($guruMapelTotalJp[$guruId][$mapelKey] ?? 0) + $jpTotal;
            $kelasMapelTotalJp[$kelasKey][$mapelKey] = ($kelasMapelTotalJp[$kelasKey][$mapelKey] ?? 0) + $jpTotal;

            // Tentukan pecahan blok ideal untuk total JP mapel ini (maksimal 3 JP per sesi, 4 JP dipecah jadi 2+2)
            $sizes = [];
            $rem = $jpTotal;
            while ($rem > 0) {
                if ($effectiveMaxBlock >= 3 && ($rem == 3 || $rem == 5 || ($rem >= 6 && $rem != 4))) {
                    $bs = 3;
                } elseif ($rem >= 2) {
                    $bs = 2;
                } else {
                    $bs = 1;
                }
                $sizes[] = $bs;
                $rem -= $bs;
            }

            // Jika jumlah blok melebihi jumlah hari aktif dan masih bisa digabung hingga 3 JP agar muat di jumlah hari tersedia
            if (count($sizes) > $numDays && $effectiveMaxBlock >= 3) {
                while (count($sizes) > $numDays && in_array(1, $sizes, true) && in_array(2, $sizes, true)) {
                    $idx1 = array_search(1, $sizes, true);
                    $idx2 = array_search(2, $sizes, true);
                    unset($sizes[$idx1], $sizes[$idx2]);
                    $sizes[] = 3;
                    $sizes = array_values($sizes);
                }
            }

            foreach ($sizes as $bs) {
                $blocks[] = [
                    'uid'                   => $uid++,
                    'penugasan_mengajar_id' => $item['penugasan_mengajar_id'],
                    'pegawai_id'            => $guruId,
                    'nama_guru'             => $item['nama_guru'],
                    'mata_pelajaran'        => $mapel,
                    'mapel_key'             => $mapelKey,
                    'nama_kelas'            => $kelas,
                    'kelas_key'             => $kelasKey,
                    'kelas_id'              => $item['kelas_id'],
                    'block_size'            => $bs,
                    'total_jp_mapel'        => $jpTotal
                ];
            }
        }

        return [
            'blocks'            => $blocks,
            'classes'           => $classes,
            'teachers'          => $teachers,
            'teacherTotalJp'    => $teacherTotalJp,
            'kelasTotalJp'      => $kelasTotalJp,
            'guruMapelTotalJp'  => $guruMapelTotalJp,
            'kelasMapelTotalJp' => $kelasMapelTotalJp
        ];
    }

    /**
     * Eksekusi 1 pass penjadwalan dengan heuristic anti-fragmentasi, anti-4JP mapel sama/hari, dan swap/relocation repair
     */
    private function runSolveAttempt(
        array $baseBlocks,
        array $days,
        array $slotLookup,
        array $slotSegments,
        array $segmentJps,
        array $overlappingJps,
        array $maxJpPerDay,
        array $teacherTotalJp,
        array $kelasTotalJp,
        array $guruMapelTotalJp,
        array $kelasMapelTotalJp,
        int $attempt
    ): array {
        $blocks = $baseBlocks;
        $numDays = max(1, count($days));

        // Hitung batas harian maksimal per (kelas, mapel) & per (guru, mapel):
        // Selalu maksimal 3 JP/hari (tidak boleh 4 JP mapel yang sama dalam 1 hari),
        // kecuali secara matematis total JP mingguan > numDays * 3 (misal guru mapel khusus 24 JP lintas 6 kelas)
        $kelasMapelCap = [];
        foreach ($kelasMapelTotalJp as $kKey => $mMap) {
            foreach ($mMap as $mKey => $tot) {
                $kelasMapelCap[$kKey][$mKey] = max(3, (int)ceil($tot / $numDays));
            }
        }
        $guruMapelCap = [];
        foreach ($guruMapelTotalJp as $gId => $mMap) {
            foreach ($mMap as $mKey => $tot) {
                $guruMapelCap[$gId][$mKey] = max(3, (int)ceil($tot / $numDays));
            }
        }

        // Urutkan blok: Blok terbesar dulu -> beban guru+mapel ketat -> guru beban tertinggi -> kelas beban tertinggi
        if ($attempt > 0) {
            mt_srand($attempt * 9973 + 17);
            $noiseMap = [];
            foreach ($blocks as $b) {
                $noiseMap[$b['uid']] = mt_rand(0, 60);
            }
        } else {
            $noiseMap = [];
        }

        usort($blocks, function ($a, $b) use ($teacherTotalJp, $kelasTotalJp, $guruMapelTotalJp, $noiseMap) {
            if ($a['block_size'] !== $b['block_size']) {
                return $b['block_size'] - $a['block_size'];
            }
            $gmA = $guruMapelTotalJp[$a['pegawai_id']][$a['mapel_key']] ?? 0;
            $gmB = $guruMapelTotalJp[$b['pegawai_id']][$b['mapel_key']] ?? 0;
            $scoreA = ($teacherTotalJp[$a['pegawai_id']] ?? 0) * 10 + ($gmA * 5) + ($kelasTotalJp[$a['kelas_key']] ?? 0) + ($noiseMap[$a['uid']] ?? 0);
            $scoreB = ($teacherTotalJp[$b['pegawai_id']] ?? 0) * 10 + ($gmB * 5) + ($kelasTotalJp[$b['kelas_key']] ?? 0) + ($noiseMap[$b['uid']] ?? 0);
            if ($scoreA !== $scoreB) {
                return $scoreB - $scoreA;
            }
            return $a['uid'] - $b['uid'];
        });

        $occupiedGuru = [];    // [guruId][day][jk] => blockUid
        $occupiedKelas = [];   // [kelasKey][day][jk] => blockUid
        $kelasMapelDay = [];   // [kelasKey][day][mapelKey] => totalJp
        $guruMapelDay = [];    // [guruId][day][mapelKey] => totalJp
        $placedBlocks = [];    // [blockUid] => ['block' => ..., 'day' => ..., 'jps' => [...]]
        $dayIndexMap = array_flip($days);
        $nextUid = count($baseBlocks) + 10000;

        $unplacedCount = 0;
        $splitCount = 0;

        foreach ($blocks as $block) {
            // Pass 1: Ketat — tanpa duplikat mapel di kelas pada hari sama & patuh batas harian guru+mapel (<= 3 JP)
            $cand = $this->findBestCandidate(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                false,
                true
            );

            if ($cand !== null) {
                $this->placeBlockAt($block, $cand['day'], $cand['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                continue;
            }

            // Pass 2: Swap / Relocation Repair dengan aturan ketat (tanpa duplikat mapel & patuh <= 3 JP guru+mapel)
            if ($this->trySwapRepair(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                false,
                true
            )) {
                continue;
            }

            // Pass 3: Izinkan mapel muncul lagi di hari sama pada kelas (tetap HARD CAP <= 3 JP/hari per kelas & patuh cap guru+mapel)
            $candSameDay = $this->findBestCandidate(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                true,
                true
            );
            if ($candSameDay !== null) {
                $this->placeBlockAt($block, $candSameDay['day'], $candSameDay['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                continue;
            }

            // Pass 4: Swap / Relocation Repair (tetap HARD CAP <= 3 JP/hari per kelas & patuh cap guru+mapel)
            if ($this->trySwapRepair(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                true,
                true
            )) {
                continue;
            }

            // Pass 5 (Darurat lintas kelas saja): jika slot guru sangat padat, coba relaksasi cap lintas-kelas
            // NAMUN tetap 100% dilarang 4 JP mapel yang sama di kelas yang sama dalam 1 hari!
            $candRelaxGuru = $this->findBestCandidate(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                true,
                false
            );
            if ($candRelaxGuru !== null) {
                $this->placeBlockAt($block, $candRelaxGuru['day'], $candRelaxGuru['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                continue;
            }

            if ($this->trySwapRepair(
                $block,
                $days,
                $dayIndexMap,
                $slotLookup,
                $slotSegments,
                $segmentJps,
                $overlappingJps,
                $maxJpPerDay,
                $occupiedGuru,
                $occupiedKelas,
                $kelasMapelDay,
                $guruMapelDay,
                $kelasMapelCap,
                $guruMapelCap,
                $placedBlocks,
                true,
                false
            )) {
                continue;
            }

            // Pass 6 (Fallback terakhir jika block_size > 1): pecah slot tanpa melanggar batas kelas <= 3 JP/hari
            if ($block['block_size'] > 1) {
                $placedParts = 0;
                $sameDayPlaced = $this->tryPlaceSplitSameDay(
                    $block,
                    $days,
                    $slotLookup,
                    $overlappingJps,
                    $maxJpPerDay,
                    $occupiedGuru,
                    $occupiedKelas,
                    $kelasMapelDay,
                    $guruMapelDay,
                    $kelasMapelCap,
                    $guruMapelCap,
                    $placedBlocks,
                    $nextUid,
                    true
                );
                if (!$sameDayPlaced) {
                    $sameDayPlaced = $this->tryPlaceSplitSameDay(
                        $block,
                        $days,
                        $slotLookup,
                        $overlappingJps,
                        $maxJpPerDay,
                        $occupiedGuru,
                        $occupiedKelas,
                        $kelasMapelDay,
                        $guruMapelDay,
                        $kelasMapelCap,
                        $guruMapelCap,
                        $placedBlocks,
                        $nextUid,
                        false
                    );
                }

                if ($sameDayPlaced) {
                    $splitCount++;
                    continue;
                }

                for ($sub = 0; $sub < $block['block_size']; $sub++) {
                    $subBlock = $block;
                    $subBlock['uid'] = $nextUid++;
                    $subBlock['block_size'] = 1;
                    $subCand = $this->findBestCandidate(
                        $subBlock,
                        $days,
                        $dayIndexMap,
                        $slotLookup,
                        $slotSegments,
                        $segmentJps,
                        $overlappingJps,
                        $maxJpPerDay,
                        $occupiedGuru,
                        $occupiedKelas,
                        $kelasMapelDay,
                        $guruMapelDay,
                        $kelasMapelCap,
                        $guruMapelCap,
                        $placedBlocks,
                        false,
                        true
                    );
                    if ($subCand === null) {
                        $subCand = $this->findBestCandidate(
                            $subBlock,
                            $days,
                            $dayIndexMap,
                            $slotLookup,
                            $slotSegments,
                            $segmentJps,
                            $overlappingJps,
                            $maxJpPerDay,
                            $occupiedGuru,
                            $occupiedKelas,
                            $kelasMapelDay,
                            $guruMapelDay,
                            $kelasMapelCap,
                            $guruMapelCap,
                            $placedBlocks,
                            true,
                            true
                        );
                    }
                    if ($subCand === null) {
                        $subCand = $this->findBestCandidate(
                            $subBlock,
                            $days,
                            $dayIndexMap,
                            $slotLookup,
                            $slotSegments,
                            $segmentJps,
                            $overlappingJps,
                            $maxJpPerDay,
                            $occupiedGuru,
                            $occupiedKelas,
                            $kelasMapelDay,
                            $guruMapelDay,
                            $kelasMapelCap,
                            $guruMapelCap,
                            $placedBlocks,
                            true,
                            false
                        );
                    }
                    if ($subCand !== null) {
                        $this->placeBlockAt($subBlock, $subCand['day'], $subCand['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                        $placedParts++;
                    } else {
                        $unplacedCount++;
                    }
                }
                if ($placedParts > 0) {
                    $splitCount++;
                }
            } else {
                $unplacedCount++;
            }
        }

        // Hitung statistik kualitas jadwal (penalty)
        $sameDayDupCount = 0;
        $adjDayDupCount = 0;
        $kelasMapelGe4Count = 0;
        foreach ($kelasMapelDay as $kKey => $dayMap) {
            foreach ($days as $idx => $d) {
                foreach (($dayMap[$d] ?? []) as $mKey => $cnt) {
                    if ($cnt >= 4) {
                        $kelasMapelGe4Count++;
                    }
                    if ($cnt > 1 && $this->countBlocksForKelasMapelDay($placedBlocks, $kKey, $d, $mKey) > 1) {
                        $sameDayDupCount++;
                    }
                    if ($idx > 0 && !empty($dayMap[$days[$idx - 1]][$mKey])) {
                        $adjDayDupCount++;
                    }
                }
            }
        }

        $guruMapelGe4Excess = 0;
        foreach ($guruMapelDay as $gId => $dayMap) {
            foreach ($dayMap as $d => $mMap) {
                foreach ($mMap as $mKey => $cnt) {
                    $cap = $guruMapelCap[$gId][$mKey] ?? 3;
                    if ($cnt > $cap) {
                        $guruMapelGe4Excess += ($cnt - $cap);
                    } elseif ($cnt >= 4) {
                        $guruMapelGe4Excess += 0; // Secara matematis wajib >= 4 JP/hari krn beban > 3 * numDays
                    }
                }
            }
        }

        // Konversi $placedBlocks menjadi daftar record jadwal terurut
        $scheduledItems = [];
        foreach ($placedBlocks as $pb) {
            $blk = $pb['block'];
            $day = $pb['day'];
            foreach ($pb['jps'] as $jk) {
                $slotObj = $slotLookup[$day][$jk];
                $scheduledItems[] = [
                    'grup_id'               => $this->grupId,
                    'slot_waktu_id'         => $slotObj['id'],
                    'hari'                  => $day,
                    'jam_ke'                => $jk,
                    'jam_mulai'             => $slotObj['jam_mulai'],
                    'jam_selesai'           => $slotObj['jam_selesai'],
                    'kelas_id'              => $blk['kelas_id'],
                    'nama_kelas'            => $blk['nama_kelas'],
                    'jenjang'               => $slotObj['jenjang'] ?? 'SD',
                    'pegawai_id'            => $blk['pegawai_id'],
                    'nama_guru'             => $blk['nama_guru'],
                    'mata_pelajaran'        => $blk['mata_pelajaran'],
                    'penugasan_mengajar_id' => $blk['penugasan_mengajar_id']
                ];
            }
        }

        $penalty = ($unplacedCount * 200000)
            + ($kelasMapelGe4Count * 100000)
            + ($guruMapelGe4Excess * 50000)
            + ($splitCount * 10000)
            + ($sameDayDupCount * 400)
            + ($adjDayDupCount * 10);

        return [
            'scheduledItems'        => $scheduledItems,
            'unplaced_count'        => $unplacedCount,
            'split_count'           => $splitCount,
            'same_day_dup_count'    => $sameDayDupCount,
            'kelas_mapel_ge4_count' => $kelasMapelGe4Count,
            'guru_mapel_ge4_excess' => $guruMapelGe4Excess,
            'penalty'               => $penalty
        ];
    }

    /**
     * Cek apakah slot jam_ke (beserta seluruh jam_ke yang rentang waktunya tumpang tindih) bebas untuk kelas & guru
     */
    private function isSlotFreeFor(
        int $guruId,
        string $kelasKey,
        string $day,
        int $jk,
        array $overlappingJps,
        array $occupiedGuru,
        array $occupiedKelas
    ): bool {
        $checkList = $overlappingJps[$day][$jk] ?? [$jk];
        foreach ($checkList as $oJk) {
            if (!empty($occupiedKelas[$kelasKey][$day][$oJk]) || !empty($occupiedGuru[$guruId][$day][$oJk])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Cari slot terbaik (day, contiguous jam_ke list) yang tidak bentrok kelas, guru, batas istirahat, dan aturan anti-4JP mapel sama/hari
     */
    private function findBestCandidate(
        array $block,
        array $days,
        array $dayIndexMap,
        array $slotLookup,
        array $slotSegments,
        array $segmentJps,
        array $overlappingJps,
        array $maxJpPerDay,
        array $occupiedGuru,
        array $occupiedKelas,
        array $kelasMapelDay,
        array $guruMapelDay,
        array $kelasMapelCap,
        array $guruMapelCap,
        array $placedBlocks,
        bool $allowSameDayMapel,
        bool $strictGuruMapelCap = true
    ): ?array {
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];
        $blockSize = $block['block_size'];

        $maxKelasDaily = $kelasMapelCap[$kelasKey][$mapelKey] ?? 3;
        $maxGuruDaily = $guruMapelCap[$guruId][$mapelKey] ?? 3;

        $bestCand = null;
        $bestScore = PHP_INT_MAX;

        foreach ($days as $day) {
            $curKelasMapelJp = (int)($kelasMapelDay[$kelasKey][$day][$mapelKey] ?? 0);
            if (!$allowSameDayMapel && $curKelasMapelJp > 0) {
                continue;
            }
            // HARD RULE: Jangan pernah melebihi batas harian per kelas+mapel (maksimal 3 JP, tidak boleh 4 JP/hari!)
            if (($curKelasMapelJp + $blockSize) > $maxKelasDaily) {
                continue;
            }

            $curGuruMapelJp = (int)($guruMapelDay[$guruId][$day][$mapelKey] ?? 0);
            if ($strictGuruMapelCap && ($curGuruMapelJp + $blockSize) > $maxGuruDaily) {
                continue;
            }

            $maxJp = $maxJpPerDay[$day] ?? 0;
            if ($maxJp < $blockSize) {
                continue;
            }

            for ($startJp = 1; $startJp <= ($maxJp - $blockSize + 1); $startJp++) {
                if (!isset($slotLookup[$day][$startJp])) {
                    continue;
                }
                $segId = $slotSegments[$day][$startJp] ?? -1;
                $canFit = true;
                $jps = [];

                for ($k = 0; $k < $blockSize; $k++) {
                    $checkJp = $startJp + $k;
                    if (
                        !isset($slotLookup[$day][$checkJp]) ||
                        ($slotSegments[$day][$checkJp] ?? -2) !== $segId ||
                        !$this->isSlotFreeFor($guruId, $kelasKey, $day, $checkJp, $overlappingJps, $occupiedGuru, $occupiedKelas)
                    ) {
                        $canFit = false;
                        break;
                    }
                    $jps[] = $checkJp;
                }

                if (!$canFit) {
                    continue;
                }

                $score = $this->scoreCandidatePlacement(
                    $block,
                    $day,
                    $startJp,
                    $segId,
                    $days,
                    $dayIndexMap,
                    $segmentJps,
                    $occupiedGuru,
                    $occupiedKelas,
                    $kelasMapelDay,
                    $guruMapelDay,
                    $placedBlocks
                );

                if ($score < $bestScore) {
                    $bestScore = $score;
                    $bestCand = ['day' => $day, 'jps' => $jps, 'score' => $score];
                }
            }
        }

        return $bestCand;
    }

    /**
     * Hitung skor kualitas penempatan kandidat (semakin kecil semakin optimal)
     */
    private function scoreCandidatePlacement(
        array $block,
        string $day,
        int $startJp,
        int $segId,
        array $days,
        array $dayIndexMap,
        array $segmentJps,
        array $occupiedGuru,
        array $occupiedKelas,
        array $kelasMapelDay,
        array $guruMapelDay,
        array $placedBlocks
    ): int {
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];
        $blockSize = $block['block_size'];

        $score = 0;

        // 1. Penalti sangat besar jika mapel sudah ada di kelas pada hari yang sama
        if (!empty($kelasMapelDay[$kelasKey][$day][$mapelKey])) {
            $score += 50000;
        }

        // 1b. Penalti sangat besar jika guru mengajar >= 4 JP mapel yang sama dalam 1 hari (lintas kelas sekalipun)
        $projectedGuruMapelJp = (int)($guruMapelDay[$guruId][$day][$mapelKey] ?? 0) + $blockSize;
        if ($projectedGuruMapelJp >= 4) {
            $score += 35000 + (($projectedGuruMapelJp - 3) * 10000);
        } elseif ($projectedGuruMapelJp === 3 && !empty($guruMapelDay[$guruId][$day][$mapelKey])) {
            $score += 120;
        }

        // 2. Penalti jika mapel ini sudah muncul pada hari berdekatan (kemarin / besok)
        $dIdx = $dayIndexMap[$day] ?? 0;
        if ($dIdx > 0 && !empty($kelasMapelDay[$kelasKey][$days[$dIdx - 1]][$mapelKey])) {
            $score += 350;
        }
        if (isset($days[$dIdx + 1]) && !empty($kelasMapelDay[$kelasKey][$days[$dIdx + 1]][$mapelKey])) {
            $score += 350;
        }

        // 3. Analisis kekosongan segmen kelas agar tidak menciptakan lubang 1-JP yatim
        $segList = $segmentJps[$day][$segId] ?? [];
        $freeBefore = 0;
        for ($jp = $startJp - 1; in_array($jp, $segList, true); $jp--) {
            if (!empty($occupiedKelas[$kelasKey][$day][$jp])) break;
            $freeBefore++;
        }
        $freeAfter = 0;
        $endJp = $startJp + $blockSize - 1;
        for ($jp = $endJp + 1; in_array($jp, $segList, true); $jp++) {
            if (!empty($occupiedKelas[$kelasKey][$day][$jp])) break;
            $freeAfter++;
        }

        if ($blockSize >= 2) {
            if ($freeBefore === 0 && $freeAfter === 0) {
                $score -= 180;
            } elseif ($freeBefore > 0 && $freeAfter > 0) {
                $score += 500;
            } else {
                $remGap = max($freeBefore, $freeAfter);
                if ($remGap % 2 === 0) {
                    $score -= 120;
                } else {
                    $score += 90;
                }
            }
        } else {
            $runLen = $freeBefore + 1 + $freeAfter;
            if ($runLen === 1) {
                $score -= 350;
            } elseif ($runLen % 2 === 1 && ($freeBefore === 0 || $freeAfter === 0)) {
                $score -= 220;
            } elseif ($freeBefore > 0 && $freeAfter > 0) {
                $score += 350;
            } else {
                $score += 220;
            }

            $singleCountToday = 0;
            foreach ($placedBlocks as $pb) {
                if ($pb['day'] === $day && $pb['block']['kelas_key'] === $kelasKey && $pb['block']['block_size'] === 1) {
                    $singleCountToday++;
                }
            }
            $score += ($singleCountToday * 160);
        }

        // 4. Penyeimbangan beban kelas & guru per hari
        $kelasDayLoad = count($occupiedKelas[$kelasKey][$day] ?? []);
        $guruDayLoad = count($occupiedGuru[$guruId][$day] ?? []);
        $score += ($kelasDayLoad * 18) + ($guruDayLoad * 8);

        // 5. Sedikit preferensi memadatkan jadwal guru yang sudah punya jam di hari tsb
        if ($guruDayLoad > 0) {
            $hasAdjTeacher = !empty($occupiedGuru[$guruId][$day][$startJp - 1]) || !empty($occupiedGuru[$guruId][$day][$endJp + 1]);
            if ($hasAdjTeacher) {
                $score -= 25;
            }
        }

        return $score;
    }

    /**
     * Coba lakukan Swap / Relocation 1-2 blok pengganggu agar blok berukuran >= 2 JP dapat masuk utuh tanpa dipecah dan tanpa melanggar aturan anti-4JP!
     */
    private function trySwapRepair(
        array $block,
        array $days,
        array $dayIndexMap,
        array $slotLookup,
        array $slotSegments,
        array $segmentJps,
        array $overlappingJps,
        array $maxJpPerDay,
        array &$occupiedGuru,
        array &$occupiedKelas,
        array &$kelasMapelDay,
        array &$guruMapelDay,
        array $kelasMapelCap,
        array $guruMapelCap,
        array &$placedBlocks,
        bool $allowSameDayTarget = false,
        bool $strictGuruMapelCap = true
    ): bool {
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];
        $blockSize = $block['block_size'];

        $maxKelasDaily = $kelasMapelCap[$kelasKey][$mapelKey] ?? 3;
        $maxGuruDaily = $guruMapelCap[$guruId][$mapelKey] ?? 3;

        $windows = [];
        foreach ($days as $day) {
            $maxJp = $maxJpPerDay[$day] ?? 0;

            for ($startJp = 1; $startJp <= ($maxJp - $blockSize + 1); $startJp++) {
                if (!isset($slotLookup[$day][$startJp])) continue;
                $segId = $slotSegments[$day][$startJp] ?? -1;

                $validSeg = true;
                $jps = [];
                $blockerMap = [];

                for ($k = 0; $k < $blockSize; $k++) {
                    $checkJp = $startJp + $k;
                    if (!isset($slotLookup[$day][$checkJp]) || ($slotSegments[$day][$checkJp] ?? -2) !== $segId) {
                        $validSeg = false;
                        break;
                    }
                    $jps[] = $checkJp;
                    $ovList = $overlappingJps[$day][$checkJp] ?? [$checkJp];
                    foreach ($ovList as $oJk) {
                        if (!empty($occupiedKelas[$kelasKey][$day][$oJk])) {
                            $blockerMap[$occupiedKelas[$kelasKey][$day][$oJk]] = true;
                        }
                        if (!empty($occupiedGuru[$guruId][$day][$oJk])) {
                            $blockerMap[$occupiedGuru[$guruId][$day][$oJk]] = true;
                        }
                    }
                }

                if (!$validSeg || empty($blockerMap) || count($blockerMap) > 2) {
                    continue;
                }

                $blockerUids = array_keys($blockerMap);
                $hasSameMapel = !empty($kelasMapelDay[$kelasKey][$day][$mapelKey]);
                $priority = ($hasSameMapel ? 100 : 0) + (count($blockerUids) * 10);
                foreach ($blockerUids as $bUid) {
                    $priority += ($placedBlocks[$bUid]['block']['block_size'] ?? 2);
                }

                $windows[] = [
                    'day'      => $day,
                    'jps'      => $jps,
                    'blockers' => $blockerUids,
                    'priority' => $priority
                ];
            }
        }

        usort($windows, fn($a, $b) => $a['priority'] - $b['priority']);

        foreach ($windows as $win) {
            $targetDay = $win['day'];
            $removedEntries = [];
            foreach ($win['blockers'] as $bUid) {
                if (!isset($placedBlocks[$bUid])) continue;
                $removedEntries[] = $placedBlocks[$bUid];
                $this->removeBlock($bUid, $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
            }

            // Setelah blocker dilepas, cek aturan same-day, HARD CAP kelas <= 3 JP, dan cap guru+mapel
            $curKelasJpAfter = (int)($kelasMapelDay[$kelasKey][$targetDay][$mapelKey] ?? 0);
            $curGuruJpAfter = (int)($guruMapelDay[$guruId][$targetDay][$mapelKey] ?? 0);
            $ruleOk = true;
            if (!$allowSameDayTarget && $curKelasJpAfter > 0) {
                $ruleOk = false;
            }
            if (($curKelasJpAfter + $blockSize) > $maxKelasDaily) {
                $ruleOk = false;
            }
            if ($strictGuruMapelCap && ($curGuruJpAfter + $blockSize) > $maxGuruDaily) {
                $ruleOk = false;
            }

            $nowFree = $ruleOk;
            if ($nowFree) {
                foreach ($win['jps'] as $jk) {
                    if (!$this->isSlotFreeFor($guruId, $kelasKey, $targetDay, $jk, $overlappingJps, $occupiedGuru, $occupiedKelas)) {
                        $nowFree = false;
                        break;
                    }
                }
            }

            if ($nowFree) {
                $this->placeBlockAt($block, $targetDay, $win['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);

                usort($removedEntries, fn($a, $b) => $b['block']['block_size'] - $a['block']['block_size']);
                $allReplaced = true;
                $newlyPlacedUids = [$block['uid']];

                foreach ($removedEntries as $remEntry) {
                    $remBlk = $remEntry['block'];
                    $cand = $this->findBestCandidate(
                        $remBlk,
                        $days,
                        $dayIndexMap,
                        $slotLookup,
                        $slotSegments,
                        $segmentJps,
                        $overlappingJps,
                        $maxJpPerDay,
                        $occupiedGuru,
                        $occupiedKelas,
                        $kelasMapelDay,
                        $guruMapelDay,
                        $kelasMapelCap,
                        $guruMapelCap,
                        $placedBlocks,
                        false,
                        $strictGuruMapelCap
                    );
                    if ($cand === null) {
                        $cand = $this->findBestCandidate(
                            $remBlk,
                            $days,
                            $dayIndexMap,
                            $slotLookup,
                            $slotSegments,
                            $segmentJps,
                            $overlappingJps,
                            $maxJpPerDay,
                            $occupiedGuru,
                            $occupiedKelas,
                            $kelasMapelDay,
                            $guruMapelDay,
                            $kelasMapelCap,
                            $guruMapelCap,
                            $placedBlocks,
                            true,
                            $strictGuruMapelCap
                        );
                    }
                    if ($cand !== null) {
                        $this->placeBlockAt($remBlk, $cand['day'], $cand['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                        $newlyPlacedUids[] = $remBlk['uid'];
                    } else {
                        $allReplaced = false;
                        break;
                    }
                }

                if ($allReplaced) {
                    return true;
                }

                foreach ($newlyPlacedUids as $nUid) {
                    $this->removeBlock($nUid, $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                }
            }

            foreach ($removedEntries as $remEntry) {
                $this->placeBlockAt($remEntry['block'], $remEntry['day'], $remEntry['jps'], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
            }
        }

        return false;
    }

    /**
     * Jika blok >= 2 JP benar-benar tidak dapat berdampingan, usahakan tetap di HARI YANG SAMA (misal dipisah istirahat)
     * namun tetap mematuhi batas anti-4JP per hari!
     */
    private function tryPlaceSplitSameDay(
        array $block,
        array $days,
        array $slotLookup,
        array $overlappingJps,
        array $maxJpPerDay,
        array &$occupiedGuru,
        array &$occupiedKelas,
        array &$kelasMapelDay,
        array &$guruMapelDay,
        array $kelasMapelCap,
        array $guruMapelCap,
        array &$placedBlocks,
        int &$nextUid,
        bool $strictGuruMapelCap = true
    ): bool {
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];
        $need = $block['block_size'];

        $maxKelasDaily = $kelasMapelCap[$kelasKey][$mapelKey] ?? 3;
        $maxGuruDaily = $guruMapelCap[$guruId][$mapelKey] ?? 3;

        foreach ($days as $day) {
            $curKelasMapelJp = (int)($kelasMapelDay[$kelasKey][$day][$mapelKey] ?? 0);
            if (($curKelasMapelJp + $need) > $maxKelasDaily) {
                continue;
            }
            $curGuruMapelJp = (int)($guruMapelDay[$guruId][$day][$mapelKey] ?? 0);
            if ($strictGuruMapelCap && ($curGuruMapelJp + $need) > $maxGuruDaily) {
                continue;
            }

            $maxJp = $maxJpPerDay[$day] ?? 0;
            $freeJps = [];
            for ($jk = 1; $jk <= $maxJp; $jk++) {
                if (
                    isset($slotLookup[$day][$jk]) &&
                    $this->isSlotFreeFor($guruId, $kelasKey, $day, $jk, $overlappingJps, $occupiedGuru, $occupiedKelas)
                ) {
                    // Pastikan slot yang dipilih tidak saling tumpang tindih satu sama lain
                    $ovSet = $overlappingJps[$day][$jk] ?? [$jk];
                    if (empty(array_intersect($ovSet, $freeJps))) {
                        $freeJps[] = $jk;
                        if (count($freeJps) >= $need) {
                            break;
                        }
                    }
                }
            }

            if (count($freeJps) >= $need) {
                for ($i = 0; $i < $need; $i++) {
                    $subBlock = $block;
                    $subBlock['uid'] = $nextUid++;
                    $subBlock['block_size'] = 1;
                    $this->placeBlockAt($subBlock, $day, [$freeJps[$i]], $occupiedGuru, $occupiedKelas, $kelasMapelDay, $guruMapelDay, $placedBlocks);
                }
                return true;
            }
        }

        return false;
    }

    private function placeBlockAt(
        array $block,
        string $day,
        array $jps,
        array &$occupiedGuru,
        array &$occupiedKelas,
        array &$kelasMapelDay,
        array &$guruMapelDay,
        array &$placedBlocks
    ): void {
        $uid = $block['uid'];
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];

        foreach ($jps as $jk) {
            $occupiedKelas[$kelasKey][$day][$jk] = $uid;
            $occupiedGuru[$guruId][$day][$jk] = $uid;
        }
        $cnt = count($jps);
        $kelasMapelDay[$kelasKey][$day][$mapelKey] = ($kelasMapelDay[$kelasKey][$day][$mapelKey] ?? 0) + $cnt;
        $guruMapelDay[$guruId][$day][$mapelKey] = ($guruMapelDay[$guruId][$day][$mapelKey] ?? 0) + $cnt;
        $placedBlocks[$uid] = [
            'block' => $block,
            'day'   => $day,
            'jps'   => $jps
        ];
    }

    private function removeBlock(
        int $uid,
        array &$occupiedGuru,
        array &$occupiedKelas,
        array &$kelasMapelDay,
        array &$guruMapelDay,
        array &$placedBlocks
    ): void {
        if (!isset($placedBlocks[$uid])) {
            return;
        }
        $entry = $placedBlocks[$uid];
        $block = $entry['block'];
        $day = $entry['day'];
        $jps = $entry['jps'];
        $guruId = $block['pegawai_id'];
        $kelasKey = $block['kelas_key'];
        $mapelKey = $block['mapel_key'];
        $cnt = count($jps);

        foreach ($jps as $jk) {
            unset($occupiedKelas[$kelasKey][$day][$jk], $occupiedGuru[$guruId][$day][$jk]);
        }
        if (!empty($kelasMapelDay[$kelasKey][$day][$mapelKey])) {
            $kelasMapelDay[$kelasKey][$day][$mapelKey] -= $cnt;
            if ($kelasMapelDay[$kelasKey][$day][$mapelKey] <= 0) {
                unset($kelasMapelDay[$kelasKey][$day][$mapelKey]);
            }
        }
        if (!empty($guruMapelDay[$guruId][$day][$mapelKey])) {
            $guruMapelDay[$guruId][$day][$mapelKey] -= $cnt;
            if ($guruMapelDay[$guruId][$day][$mapelKey] <= 0) {
                unset($guruMapelDay[$guruId][$day][$mapelKey]);
            }
        }
        unset($placedBlocks[$uid]);
    }

    private function countBlocksForKelasMapelDay(array $placedBlocks, string $kelasKey, string $day, string $mapelKey): int
    {
        $cnt = 0;
        foreach ($placedBlocks as $pb) {
            if ($pb['day'] === $day && $pb['block']['kelas_key'] === $kelasKey && $pb['block']['mapel_key'] === $mapelKey) {
                $cnt++;
            }
        }
        return $cnt;
    }
}
