<?php
/**
 * AbsenReminderService
 * Layanan Push Notification Real-Time Otomatis untuk Pengingat Presensi Pegawai:
 * 1. Belum Absen Masuk  : otomatis terkirim saat melewati jam_masuk_batas efektif masing-masing pegawai
 * 2. Belum Absen Pulang : otomatis terkirim saat tiba/melewati jam_pulang_mulai efektif (bagi yang sudah Check-In)
 *
 * Mengikuti jadwal kerja efektif per pegawai (Per Hari -> Khusus Pegawai -> Khusus Unit -> Global / Sabtu Khusus)
 * serta otomatis melewati Hari Minggu, Hari Libur (absen_pegawai_libur), dan pegawai yang sedang Izin/Sakit/Cuti/Dinas Luar.
 */

if (defined('BASE_PATH') && is_file(BASE_PATH . '/core/WebPushService.php')) {
    require_once BASE_PATH . '/core/WebPushService.php';
}
if (defined('MODULES_PATH') && is_file(MODULES_PATH . '/kelola-absen-pegawai/models/AbsenPegawaiModel.php')) {
    require_once MODULES_PATH . '/kelola-absen-pegawai/models/AbsenPegawaiModel.php';
}

class AbsenReminderService
{
    public const TOPIC_MASUK  = 'absen_belum_masuk';
    public const TOPIC_PULANG = 'absen_belum_pulang';

    /**
     * Ambil pengaturan pengingat push absensi dari tabel settings
     */
    public static function getSettings(): array
    {
        $defaults = [
            'absen_reminder_enabled'         => '1',
            'absen_reminder_masuk_enabled'   => '1',
            'absen_reminder_pulang_enabled'  => '1',
            'absen_reminder_masuk_delay'     => '0',   // menit setelah jam_masuk_batas
            'absen_reminder_pulang_delay'    => '0',   // menit setelah jam_pulang_mulai
            'absen_reminder_repeat_minutes'  => '30',  // pengingat ulang 1x jika masih belum absen (0 = nonaktif)
            'absen_reminder_cron_key'        => '',
        ];

        $settings = $defaults;
        try {
            $db = Database::getInstance();
            $keys = array_keys($defaults);
            $ph = implode(',', array_fill(0, count($keys), '?'));
            $rows = $db->findAll(
                "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ({$ph})",
                $keys
            );
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = (string)($row['setting_value'] ?? '');
            }

            if (trim((string)$settings['absen_reminder_cron_key']) === '') {
                $newKey = bin2hex(random_bytes(16));
                self::upsertSetting($db, 'absen_reminder_cron_key', $newKey);
                $settings['absen_reminder_cron_key'] = $newKey;
            }
        } catch (\Throwable $e) {
            error_log('AbsenReminderService::getSettings error: ' . $e->getMessage());
        }

        $settings['masuk_delay_minutes']  = max(0, min(120, (int)($settings['absen_reminder_masuk_delay'] ?? 0)));
        $settings['pulang_delay_minutes'] = max(0, min(180, (int)($settings['absen_reminder_pulang_delay'] ?? 0)));
        $settings['repeat_minutes']       = max(0, min(180, (int)($settings['absen_reminder_repeat_minutes'] ?? 30)));
        $settings['effective_base_url']   = self::resolveEffectiveBaseUrl();

        return $settings;
    }

    /**
     * Simpan pengaturan pengingat push absensi
     */
    public static function saveSettings(array $input): array
    {
        $db = Database::getInstance();

        $updates = [
            'absen_reminder_enabled'        => (!empty($input['absen_reminder_enabled']) && $input['absen_reminder_enabled'] !== '0') ? '1' : '0',
            'absen_reminder_masuk_enabled'  => (!empty($input['absen_reminder_masuk_enabled']) && $input['absen_reminder_masuk_enabled'] !== '0') ? '1' : '0',
            'absen_reminder_pulang_enabled' => (!empty($input['absen_reminder_pulang_enabled']) && $input['absen_reminder_pulang_enabled'] !== '0') ? '1' : '0',
            'absen_reminder_masuk_delay'    => (string)max(0, min(120, (int)($input['absen_reminder_masuk_delay'] ?? 0))),
            'absen_reminder_pulang_delay'   => (string)max(0, min(180, (int)($input['absen_reminder_pulang_delay'] ?? 0))),
            'absen_reminder_repeat_minutes' => (string)max(0, min(180, (int)($input['absen_reminder_repeat_minutes'] ?? 30))),
        ];

        foreach ($updates as $k => $v) {
            self::upsertSetting($db, $k, $v);
        }

        self::clearAutoCheckLock();
        return self::getSettings();
    }

    private static function upsertSetting(Database $db, string $key, string $val): void
    {
        $rows = $db->findAll("SELECT id FROM settings WHERE setting_key = ? ORDER BY id ASC", [$key]);
        if (!empty($rows)) {
            $primaryId = (int)$rows[0]['id'];
            if (count($rows) > 1) {
                $db->query("DELETE FROM settings WHERE setting_key = ? AND id != ?", [$key, $primaryId]);
            }
            $db->query("UPDATE settings SET setting_value = ? WHERE id = ?", [$val, $primaryId]);
        } else {
            $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $val]);
        }
    }

    private static function resolveEffectiveBaseUrl(): string
    {
        try {
            $db = Database::getInstance();
            $row = $db->find("SELECT setting_value FROM settings WHERE setting_key = 'jurnal_staff_wa_base_url' LIMIT 1");
            $saved = trim((string)($row['setting_value'] ?? ''));
            if ($saved !== '') {
                return rtrim($saved, '/');
            }
        } catch (\Throwable $e) {}

        $envAppUrl = getenv('APP_URL');
        if ($envAppUrl !== false && trim((string)$envAppUrl) !== '') {
            return rtrim(trim((string)$envAppUrl), '/');
        }
        if (defined('BASE_URL') && trim((string)BASE_URL) !== '') {
            return rtrim((string)BASE_URL, '/');
        }
        return 'http://localhost/portal-bip';
    }

    /**
     * Cek apakah tanggal tersebut adalah hari libur (Minggu atau terdaftar di absen_pegawai_libur)
     */
    public static function isHoliday(string $date): ?string
    {
        $ts = strtotime($date);
        if (!$ts) {
            return null;
        }
        if ((int)date('N', $ts) === 7) {
            return 'Hari Minggu';
        }
        try {
            $row = Database::getInstance()->find(
                "SELECT nama_libur FROM absen_pegawai_libur WHERE tanggal = ? LIMIT 1",
                [$date]
            );
            if ($row && !empty($row['nama_libur'])) {
                return (string)$row['nama_libur'];
            }
        } catch (\Throwable $e) {}
        return null;
    }

    /**
     * Ambil ringkasan statistik push pengingat absen hari ini untuk tampilan admin
     */
    public static function getTodaySummary(?string $date = null): array
    {
        $date = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) ? $date : date('Y-m-d');
        $summary = [
            'active_devices' => 0,
            'sent_masuk'     => 0,
            'sent_pulang'    => 0,
            'holiday'        => self::isHoliday($date),
            'recent_logs'    => [],
        ];
        try {
            WebPushService::ensureTablesExist();
            $db = Database::getInstance();
            $dev = $db->find("SELECT COUNT(DISTINCT endpoint_hash) AS c FROM web_push_subscriptions WHERE is_active = 1");
            $summary['active_devices'] = (int)($dev['c'] ?? 0);

            $m = $db->find(
                "SELECT COUNT(*) AS c FROM web_push_logs WHERE topic = ? AND tanggal = ? AND status = 'success'",
                [self::TOPIC_MASUK, $date]
            );
            $summary['sent_masuk'] = (int)($m['c'] ?? 0);

            $p = $db->find(
                "SELECT COUNT(*) AS c FROM web_push_logs WHERE topic = ? AND tanggal = ? AND status = 'success'",
                [self::TOPIC_PULANG, $date]
            );
            $summary['sent_pulang'] = (int)($p['c'] ?? 0);

            $summary['recent_logs'] = $db->findAll("
                SELECT l.topic, l.slot_waktu, l.title, l.status, l.created_at,
                       COALESCE(p.nama, u.full_name, CONCAT('Pegawai #', l.pegawai_id)) AS penerima
                FROM web_push_logs l
                LEFT JOIN pegawai p ON p.id = l.pegawai_id
                LEFT JOIN users u ON u.id = l.user_id
                WHERE l.topic IN (?, ?) AND l.tanggal = ?
                ORDER BY l.id DESC
                LIMIT 12
            ", [self::TOPIC_MASUK, self::TOPIC_PULANG, $date]);
        } catch (\Throwable $e) {}

        return $summary;
    }

    /**
     * Kumpulkan penerima yang punya langganan Web Push aktif + petakan ke pegawai_id aktif beserta jadwal kerja efektif hari ini
     */
    private static function getActiveSubscribedPegawaiWithContext(string $date): array
    {
        WebPushService::ensureTablesExist();
        if (class_exists('AbsenPegawaiModel')) {
            AbsenPegawaiModel::init();
        }
        $db = Database::getInstance();

        $subs = $db->findAll("SELECT * FROM web_push_subscriptions WHERE is_active = 1 ORDER BY id DESC");
        if (empty($subs)) {
            return [];
        }

        // Petakan semua pegawai aktif (by id, email, nama)
        $pegawaiRows = $db->findAll("
            SELECT
                p.id,
                p.nama,
                p.gelar,
                p.email,
                COALESCE(
                    (
                        SELECT (mu.nama COLLATE utf8mb4_unicode_ci)
                        FROM `pegawai_penugasan` pp
                        INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                        INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE pp.pegawai_id = p.id AND pp.status = 'Aktif'
                        ORDER BY pp.id DESC
                        LIMIT 1
                    ),
                    NULLIF(TRIM(p.unit_tugas), ''),
                    'Yayasan'
                ) AS unit_tugas_efektif,
                l.mode_lokasi AS peg_mode,
                l.jam_masuk_mulai AS peg_jam_masuk_mulai,
                l.jam_masuk_batas AS peg_jam_masuk_batas,
                l.jam_pulang_mulai AS peg_jam_pulang_mulai
            FROM `pegawai` p
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            WHERE p.is_active = 1
        ");

        $pegById = [];
        $pegByEmail = [];
        $pegByName = [];
        foreach ($pegawaiRows as $pr) {
            $pid = (int)$pr['id'];
            $pegById[$pid] = $pr;
            $em = strtolower(trim((string)($pr['email'] ?? '')));
            if ($em !== '') {
                $pegByEmail[$em] = $pid;
            }
            $nm = strtolower(trim((string)($pr['nama'] ?? '')));
            if ($nm !== '') {
                $pegByName[$nm] = $pid;
            }
        }

        // Petakan users untuk fallback pencocokan subscription yang hanya punya user_id
        $userMap = [];
        try {
            $uRows = $db->findAll("SELECT id, email, full_name FROM users WHERE is_active = 1");
            foreach ($uRows as $ur) {
                $userMap[(int)$ur['id']] = $ur;
            }
        } catch (\Throwable $e) {}

        // Kelompokkan subscription per pegawai_id (deduplikasi per endpoint_hash)
        $recipients = [];
        foreach ($subs as $sub) {
            $pid = (int)($sub['pegawai_id'] ?? 0);
            $uid = (int)($sub['user_id'] ?? 0);

            if ($pid <= 0 && $uid > 0 && isset($userMap[$uid])) {
                $u = $userMap[$uid];
                $uEmail = strtolower(trim((string)($u['email'] ?? '')));
                $uName  = strtolower(trim((string)($u['full_name'] ?? '')));
                if ($uEmail !== '' && isset($pegByEmail[$uEmail])) {
                    $pid = $pegByEmail[$uEmail];
                } elseif ($uName !== '' && isset($pegByName[$uName])) {
                    $pid = $pegByName[$uName];
                }
            }

            // Hanya kirim pengingat absen ke pegawai aktif yang valid
            if ($pid <= 0 || !isset($pegById[$pid])) {
                continue;
            }

            if (!isset($recipients[$pid])) {
                $recipients[$pid] = [
                    'pegawai_id' => $pid,
                    'user_id'    => $uid ?: null,
                    'pegawai'    => $pegById[$pid],
                    'subs'       => [],
                ];
            } elseif (empty($recipients[$pid]['user_id']) && $uid > 0) {
                $recipients[$pid]['user_id'] = $uid;
            }

            $hash = (string)($sub['endpoint_hash'] ?? hash('sha256', (string)($sub['endpoint'] ?? '')));
            if ($hash !== '') {
                $recipients[$pid]['subs'][$hash] = $sub;
            }
        }

        if (empty($recipients)) {
            return [];
        }

        // Ambil pengaturan global, lokasi unit, jadwal harian per pegawai, dan log absen hari ini sekaligus (batch, cepat)
        $global = class_exists('AbsenPegawaiModel')
            ? AbsenPegawaiModel::getPengaturanGlobal()
            : [
                'jam_masuk_mulai'  => '06:00:00',
                'jam_masuk_batas'  => '07:30:00',
                'jam_pulang_mulai' => '15:00:00',
            ];

        $unitMap = [];
        try {
            $uLocs = $db->findAll("SELECT * FROM absen_pegawai_lokasi_unit");
            foreach ($uLocs as $ul) {
                $unitMap[trim((string)$ul['unit_tugas'])] = $ul;
            }
        } catch (\Throwable $e) {}

        $dailyAll = [];
        try {
            $dRows = $db->findAll("SELECT pegawai_id, hari_ke, jam_masuk_mulai, jam_masuk_batas, jam_pulang_mulai FROM absen_pegawai_jam_harian");
            foreach ($dRows as $dr) {
                $dpid = (int)$dr['pegawai_id'];
                $hk   = (int)$dr['hari_ke'];
                $dailyAll[$dpid][$hk] = [
                    'jam_masuk_mulai'  => $dr['jam_masuk_mulai'] ? substr((string)$dr['jam_masuk_mulai'], 0, 5) : '',
                    'jam_masuk_batas'  => substr((string)$dr['jam_masuk_batas'], 0, 5),
                    'jam_pulang_mulai' => $dr['jam_pulang_mulai'] ? substr((string)$dr['jam_pulang_mulai'], 0, 5) : '',
                    'raw_masuk_mulai'  => $dr['jam_masuk_mulai'],
                    'raw_masuk_batas'  => $dr['jam_masuk_batas'],
                    'raw_pulang_mulai' => $dr['jam_pulang_mulai'],
                ];
            }
        } catch (\Throwable $e) {}

        $logMap = [];
        try {
            $lRows = $db->findAll(
                "SELECT pegawai_id, jam_masuk, jam_pulang, status FROM absen_pegawai_log WHERE tanggal = ?",
                [$date]
            );
            foreach ($lRows as $lr) {
                $logMap[(int)$lr['pegawai_id']] = $lr;
            }
        } catch (\Throwable $e) {}

        // Cek pegawai yang memiliki izin/cuti disetujui pada tanggal ini
        $exemptPegawaiIds = [];
        try {
            $izRows = $db->findAll(
                "SELECT DISTINCT pegawai_id FROM izin_guru WHERE status = 'Disetujui' AND tanggal_mulai <= ? AND COALESCE(tanggal_selesai, tanggal_mulai) >= ?",
                [$date, $date]
            );
            foreach ($izRows as $ir) {
                $exemptPegawaiIds[(int)$ir['pegawai_id']] = true;
            }
        } catch (\Throwable $e) {}
        try {
            $ctRows = $db->findAll(
                "SELECT DISTINCT pegawai_id FROM cuti_pegawai WHERE status = 'Disetujui' AND tanggal_mulai <= ? AND COALESCE(tanggal_selesai, tanggal_mulai) >= ?",
                [$date, $date]
            );
            foreach ($ctRows as $cr) {
                $exemptPegawaiIds[(int)$cr['pegawai_id']] = true;
            }
        } catch (\Throwable $e) {}

        foreach ($recipients as $pid => &$rec) {
            $pRow = $rec['pegawai'];
            $unitEf = trim((string)($pRow['unit_tugas_efektif'] ?? ''));
            $uRow = ($unitEf !== '' && isset($unitMap[$unitEf])) ? $unitMap[$unitEf] : null;
            $pRow['unit_is_custom']        = $uRow ? (int)($uRow['is_custom'] ?? 0) : 0;
            $pRow['unit_jam_masuk_mulai']  = $uRow['jam_masuk_mulai'] ?? null;
            $pRow['unit_jam_masuk_batas']  = $uRow['jam_masuk_batas'] ?? null;
            $pRow['unit_jam_pulang_mulai'] = $uRow['jam_pulang_mulai'] ?? null;

            $dailyMap = $dailyAll[$pid] ?? [];
            $jam = class_exists('AbsenPegawaiModel')
                ? AbsenPegawaiModel::resolvePegawaiJamForDate($pRow, $dailyMap, $global, $date)
                : [
                    'jam_masuk_mulai'  => $global['jam_masuk_mulai'] ?? '06:00:00',
                    'jam_masuk_batas'  => $global['jam_masuk_batas'] ?? '07:30:00',
                    'jam_pulang_mulai' => $global['jam_pulang_mulai'] ?? '15:00:00',
                ];

            $rec['jam']       = $jam;
            $rec['absen_log'] = $logMap[$pid] ?? null;
            $rec['is_exempt'] = isset($exemptPegawaiIds[$pid]);
            $rec['subs']      = array_values($rec['subs']);
        }
        unset($rec);

        return array_values($recipients);
    }

    /**
     * Cek deduplikasi pengiriman di web_push_logs
     */
    private static function wasRecipientSent(string $topic, string $date, string $slot, int $pegawaiId): bool
    {
        $row = Database::getInstance()->find(
            "SELECT 1 FROM web_push_logs WHERE topic = ? AND tanggal = ? AND slot_waktu = ? AND pegawai_id = ? AND status = 'success' LIMIT 1",
            [$topic, $date, $slot, $pegawaiId]
        );
        return (bool)$row;
    }

    /**
     * Kirim notifikasi ke seluruh subscription milik 1 pegawai + catat ke web_push_logs
     */
    private static function sendToRecipient(array $rec, array $payload, string $topic, string $date, string $slot): array
    {
        $subs = $rec['subs'] ?? [];
        if (empty($subs)) {
            return ['success' => false, 'sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;
        $lastCode = 0;
        $lastErr = '';

        foreach ($subs as $sub) {
            $res = WebPushService::sendRawPush($sub, $payload);
            $lastCode = (int)($res['http_code'] ?? 0);
            if (!empty($res['success'])) {
                $sent++;
            } else {
                $failed++;
                $lastErr = (string)($res['message'] ?? 'Gagal kirim push');
            }
        }

        $ok = ($sent > 0);
        try {
            Database::getInstance()->insert('web_push_logs', [
                'pegawai_id'    => (int)$rec['pegawai_id'],
                'user_id'       => !empty($rec['user_id']) ? (int)$rec['user_id'] : null,
                'topic'         => substr($topic, 0, 60),
                'tanggal'       => $date,
                'slot_waktu'    => substr($slot, 0, 15),
                'title'         => substr((string)($payload['title'] ?? 'Portal BIP'), 0, 180),
                'body'          => (string)($payload['body'] ?? ''),
                'url'           => substr((string)($payload['url'] ?? '/mobile/absen'), 0, 255),
                'status'        => $ok ? 'success' : 'failed',
                'http_code'     => $lastCode ?: null,
                'error_message' => $ok ? null : ($lastErr !== '' ? $lastErr : null),
            ]);
        } catch (\Throwable $e) {
            error_log('AbsenReminderService log error: ' . $e->getMessage());
        }

        // Mirror ke FCM Native (Android/iOS app dengan suara grow_one.mp3 saat tertutup)
        try {
            $fcmPath = BASE_PATH . '/core/FcmNativeService.php';
            if (is_file($fcmPath)) {
                require_once $fcmPath;
                if (class_exists('FcmNativeService') && FcmNativeService::isConfigured()) {
                    $fcmRes = FcmNativeService::sendToTargets(
                        !empty($rec['user_id']) ? [(int)$rec['user_id']] : [],
                        !empty($rec['pegawai_id']) ? [(int)$rec['pegawai_id']] : [],
                        $payload,
                        ['topic' => $topic, 'tanggal' => $date, 'slot_waktu' => $slot, 'pegawai_id' => (int)($rec['pegawai_id'] ?? 0)]
                    );
                    $sent += (int)($fcmRes['sent'] ?? 0);
                    $failed += (int)($fcmRes['failed'] ?? 0);
                    if (!empty($fcmRes['sent'])) {
                        $ok = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('AbsenReminderService FCM mirror error: ' . $e->getMessage());
        }

        return ['success' => $ok, 'sent' => $sent, 'failed' => $failed];
    }

    /**
     * Evaluasi & kirim otomatis Push Notification untuk:
     * - Belum Absen Masuk (melewati jam_masuk_batas efektif masing-masing pegawai)
     * - Belum Absen Pulang (tiba/melewati jam_pulang_mulai efektif bagi yang sudah Check-In)
     */
    public static function runScheduledDispatch(
        ?string $date = null,
        string $triggerSource = 'cron',
        bool $force = false,
        ?string $onlyCategory = null
    ): array {
        @set_time_limit(120);
        $settings = self::getSettings();
        $date = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) ? $date : date('Y-m-d');

        if (!$force && ($settings['absen_reminder_enabled'] ?? '1') !== '1') {
            return [
                'success' => true,
                'skipped' => true,
                'reason'  => 'Pengingat otomatis Absen Pegawai sedang dinonaktifkan.',
                'sent'    => 0,
            ];
        }

        $holidayName = self::isHoliday($date);
        if (!$force && $holidayName !== null) {
            return [
                'success' => true,
                'skipped' => true,
                'reason'  => "Hari ini libur ({$holidayName}), pengingat absen dilewati.",
                'sent'    => 0,
            ];
        }

        $recipients = self::getActiveSubscribedPegawaiWithContext($date);
        if (empty($recipients)) {
            return [
                'success' => true,
                'skipped' => true,
                'reason'  => 'Belum ada pegawai aktif yang menyalakan Push Notification di perangkatnya.',
                'sent'    => 0,
            ];
        }

        $nowTs          = time();
        $nowHi          = date('H:i', $nowTs);
        $masukEnabled   = ($settings['absen_reminder_masuk_enabled'] ?? '1') === '1';
        $pulangEnabled  = ($settings['absen_reminder_pulang_enabled'] ?? '1') === '1';
        $masukDelaySec  = ((int)$settings['masuk_delay_minutes']) * 60;
        $pulangDelaySec = ((int)$settings['pulang_delay_minutes']) * 60;
        $repeatSec      = ((int)$settings['repeat_minutes']) * 60;

        $baseUrl  = $settings['effective_base_url'];
        $iconUrl  = $baseUrl . '/public/images/pwa/icon-192.png';
        $badgeUrl = $baseUrl . '/public/images/pwa/badge-96.png';
        $absenUrl = $baseUrl . '/mobile/absen';

        $dispatched = [
            'masuk'  => 0,
            'pulang' => 0,
        ];

        $exemptStatuses = ['izin', 'sakit', 'cuti', 'dinas luar'];

        foreach ($recipients as $rec) {
            $pid  = (int)$rec['pegawai_id'];
            $nama = trim((string)($rec['pegawai']['nama'] ?? 'Pegawai'));
            $log  = $rec['absen_log'];
            $jam  = $rec['jam'];

            // Lewati pegawai yang sedang Izin/Sakit/Cuti/Dinas Luar (kecuali uji paksa)
            $logStatus = strtolower(trim((string)($log['status'] ?? '')));
            if (!$force && ($rec['is_exempt'] || in_array($logStatus, $exemptStatuses, true))) {
                continue;
            }

            $hasMasuk  = !empty($log['jam_masuk']) && $log['jam_masuk'] !== '00:00:00';
            $hasPulang = !empty($log['jam_pulang']) && $log['jam_pulang'] !== '00:00:00';

            $jamMasukBatas  = substr((string)($jam['jam_masuk_batas'] ?? '07:30:00'), 0, 5);
            $jamPulangMulai = substr((string)($jam['jam_pulang_mulai'] ?? '15:00:00'), 0, 5);

            $masukBatasTs  = strtotime($date . ' ' . $jamMasukBatas . ':00');
            $pulangMulaiTs = strtotime($date . ' ' . $jamPulangMulai . ':00');
            $cutoffMasukTs = min($pulangMulaiTs ?: strtotime($date . ' 15:00:00'), strtotime($date . ' 17:00:00'));
            $cutoffPulangTs = strtotime($date . ' 22:00:00');

            // 1. BELUM ABSEN MASUK (melewati jam jadwal masuk)
            if (($onlyCategory === null || $onlyCategory === 'masuk') && ($force || $masukEnabled)) {
                if (!$hasMasuk && $masukBatasTs) {
                    $trigger1Ts = $masukBatasTs + $masukDelaySec;
                    $slotToSend = null;

                    if ($force) {
                        $slotToSend = 'masuk_manual_' . date('Hi', $nowTs);
                    } elseif ($nowTs > $trigger1Ts && $nowTs < $cutoffMasukTs) {
                        if (!self::wasRecipientSent(self::TOPIC_MASUK, $date, 'masuk_1', $pid)) {
                            $slotToSend = 'masuk_1';
                        } elseif ($repeatSec > 0 && $nowTs >= ($trigger1Ts + $repeatSec) && !self::wasRecipientSent(self::TOPIC_MASUK, $date, 'masuk_2', $pid)) {
                            $slotToSend = 'masuk_2';
                        }
                    }

                    if ($slotToSend !== null) {
                        $isRepeat = ($slotToSend === 'masuk_2');
                        $payload = [
                            'title'       => $isRepeat ? '⚠️ Pengingat Ulang: Belum Absen Masuk!' : '⏰ Anda Belum Absen Masuk!',
                            'body'        => "Halo {$nama}, jam jadwal masuk Anda ({$jamMasukBatas} WITA) sudah terlewat dan Anda belum Check-In hari ini. Segera lakukan absen masuk di Portal Mobile.",
                            'url'         => $absenUrl,
                            'tag'         => "absen-masuk-{$date}-{$slotToSend}",
                            'pakai_suara' => true,
                            'icon'        => $iconUrl,
                            'badge'       => $badgeUrl,
                        ];
                        $res = self::sendToRecipient($rec, $payload, self::TOPIC_MASUK, $date, $slotToSend);
                        if (!empty($res['success'])) {
                            $dispatched['masuk']++;
                        }
                    }
                }
            }

            // 2. BELUM ABSEN PULANG (sudah Check-In, belum Check-Out, jam pulang sudah tiba/terlewat)
            if (($onlyCategory === null || $onlyCategory === 'pulang') && ($force || $pulangEnabled)) {
                if ($hasMasuk && !$hasPulang && $pulangMulaiTs) {
                    $trigger1Ts = $pulangMulaiTs + $pulangDelaySec;
                    $slotToSend = null;

                    if ($force) {
                        $slotToSend = 'pulang_manual_' . date('Hi', $nowTs);
                    } elseif ($nowTs >= $trigger1Ts && $nowTs <= $cutoffPulangTs) {
                        if (!self::wasRecipientSent(self::TOPIC_PULANG, $date, 'pulang_1', $pid)) {
                            $slotToSend = 'pulang_1';
                        } elseif ($repeatSec > 0 && $nowTs >= ($trigger1Ts + $repeatSec) && !self::wasRecipientSent(self::TOPIC_PULANG, $date, 'pulang_2', $pid)) {
                            $slotToSend = 'pulang_2';
                        }
                    }

                    if ($slotToSend !== null) {
                        $isRepeat = ($slotToSend === 'pulang_2');
                        $payload = [
                            'title'       => $isRepeat ? '🔔 Pengingat Ulang: Belum Absen Pulang!' : '🏠 Jangan Lupa Absen Pulang!',
                            'body'        => "Halo {$nama}, jadwal pulang Anda ({$jamPulangMulai} WITA) sudah tiba/terlewat dan Anda belum melakukan Check-Out hari ini. Yuk absen pulang sekarang.",
                            'url'         => $absenUrl,
                            'tag'         => "absen-pulang-{$date}-{$slotToSend}",
                            'pakai_suara' => true,
                            'icon'        => $iconUrl,
                            'badge'       => $badgeUrl,
                        ];
                        $res = self::sendToRecipient($rec, $payload, self::TOPIC_PULANG, $date, $slotToSend);
                        if (!empty($res['success'])) {
                            $dispatched['pulang']++;
                        }
                    }
                }
            }
        }

        $totalSent = $dispatched['masuk'] + $dispatched['pulang'];
        return [
            'success'        => true,
            'skipped'        => false,
            'trigger_source' => $triggerSource,
            'date'           => $date,
            'time_wita'      => $nowHi,
            'sent'           => $totalSent,
            'breakdown'      => $dispatched,
            'message'        => $totalSent > 0
                ? "Push Notification Absen terkirim ke {$totalSent} pegawai (Belum Masuk: {$dispatched['masuk']}, Belum Pulang: {$dispatched['pulang']})."
                : 'Tidak ada pegawai yang perlu diingatkan saat ini (semua sudah absen, belum lewat jadwal, atau sudah menerima pengingat).',
        ];
    }

    /**
     * Auto-check ringan yang dipanggil di shutdown hook web request (berjalan setelah respons selesai dikirim ke browser)
     */
    public static function autoDispatchIfNeeded(): ?array
    {
        try {
            $nowHi = date('H:i');
            if ($nowHi < '06:00' || $nowHi > '22:00') {
                return null;
            }

            $lockFile = self::getAutoCheckLockPath();
            $today = date('Y-m-d');
            $nowTs = time();
            $lockData = [];
            if (is_file($lockFile)) {
                $raw = @file_get_contents($lockFile);
                if ($raw) {
                    $parsed = json_decode($raw, true);
                    if (is_array($parsed)) {
                        $lockData = $parsed;
                    }
                }
            }

            if (($lockData['date'] ?? '') === $today && ($nowTs - (int)($lockData['last_check_ts'] ?? 0)) < 30) {
                return null;
            }

            $lockData['date'] = $today;
            $lockData['last_check_ts'] = $nowTs;
            @file_put_contents($lockFile, json_encode($lockData));

            return self::runScheduledDispatch($today, 'auto_scheduler', false, null);
        } catch (\Throwable $e) {
            error_log('AbsenReminderService::autoDispatchIfNeeded error: ' . $e->getMessage());
            return null;
        }
    }

    private static function getStorageLogsDir(): string
    {
        $dir = defined('STORAGE_PATH') ? (STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs') : sys_get_temp_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            $dir = sys_get_temp_dir();
        }
        return rtrim($dir, '/\\');
    }

    private static function getAutoCheckLockPath(): string
    {
        return self::getStorageLogsDir() . DIRECTORY_SEPARATOR . 'absen_autocheck.json';
    }

    public static function clearAutoCheckLock(): void
    {
        $lockFile = self::getAutoCheckLockPath();
        if (is_file($lockFile)) {
            @unlink($lockFile);
        }
    }
}
