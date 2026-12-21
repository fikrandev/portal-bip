<?php
/**
 * IbadahReminderService
 * Layanan Pengingat Push Notification Real-Time untuk Mutaba'ah Ibadah Harian:
 * - Sholat 5 Waktu: otomatis 10 menit sebelum masuk waktu sholat (Kota Palu / WITA)
 * - Dzikir Harian: mengingatkan jika belum centang ("Kau belum dzikir hari ini, yuk berdzikir")
 * - Tilawah Al-Qur'an: mengingatkan jika belum centang ("Kamu belum tilawah hari ini, yuk tilawah")
 * - Tadabbur Harian: mengingatkan jika belum centang ("Kamu belum tadabbur hari ini, yuk tadabbur")
 */

if (defined('BASE_PATH') && is_file(BASE_PATH . '/core/WebPushService.php')) {
    require_once BASE_PATH . '/core/WebPushService.php';
}

class IbadahReminderService
{
    public const TIMEZONE = 'Asia/Makassar';
    public const DEFAULT_LAT = -0.8917;
    public const DEFAULT_LNG = 119.8707;
    public const DEFAULT_TZ_OFFSET = 8.0;

    public const DEFAULT_DZIKIR_SCHEDULES   = '08:30,16:30';
    public const DEFAULT_TILAWAH_SCHEDULES  = '10:30,19:45';
    public const DEFAULT_TADABBUR_SCHEDULES = '14:00,20:15';

    public const PRAYER_LABELS = [
        'subuh'   => 'Subuh',
        'dzuhur'  => 'Dzuhur',
        'ashar'   => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya'    => 'Isya',
    ];

    /**
     * Ambil pengaturan pengingat ibadah dari tabel settings
     */
    public static function getSettings(): array
    {
        $defaults = [
            'ibadah_reminder_enabled'     => '1',
            'ibadah_sholat_enabled'       => '1',
            'ibadah_sholat_lead_minutes'  => '10',
            'ibadah_dzikir_enabled'       => '1',
            'ibadah_dzikir_schedules'     => self::DEFAULT_DZIKIR_SCHEDULES,
            'ibadah_tilawah_enabled'      => '1',
            'ibadah_tilawah_schedules'    => self::DEFAULT_TILAWAH_SCHEDULES,
            'ibadah_tadabbur_enabled'     => '1',
            'ibadah_tadabbur_schedules'   => self::DEFAULT_TADABBUR_SCHEDULES,
            'ibadah_reminder_cron_key'    => '',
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

            if (trim((string)$settings['ibadah_reminder_cron_key']) === '') {
                $newKey = bin2hex(random_bytes(16));
                self::upsertSetting($db, 'ibadah_reminder_cron_key', $newKey);
                $settings['ibadah_reminder_cron_key'] = $newKey;
            }
        } catch (\Throwable $e) {
            error_log('IbadahReminderService::getSettings error: ' . $e->getMessage());
        }

        $settings['dzikir_schedules_array'] = self::parseSchedulesString(
            $settings['ibadah_dzikir_schedules'],
            ['08:30', '16:30']
        );
        $settings['tilawah_schedules_array'] = self::parseSchedulesString(
            $settings['ibadah_tilawah_schedules'],
            ['10:30', '19:45']
        );
        $settings['tadabbur_schedules_array'] = self::parseSchedulesString(
            $settings['ibadah_tadabbur_schedules'],
            ['14:00', '20:15']
        );
        $settings['lead_minutes'] = max(1, min(60, (int)($settings['ibadah_sholat_lead_minutes'] ?? 10)));
        $settings['effective_base_url'] = self::resolveEffectiveBaseUrl();

        return $settings;
    }

    /**
     * Simpan pengaturan pengingat ibadah
     */
    public static function saveSettings(array $input): array
    {
        $db = Database::getInstance();

        $updates = [
            'ibadah_reminder_enabled'    => (!empty($input['ibadah_reminder_enabled']) && $input['ibadah_reminder_enabled'] !== '0') ? '1' : '0',
            'ibadah_sholat_enabled'      => (!empty($input['ibadah_sholat_enabled']) && $input['ibadah_sholat_enabled'] !== '0') ? '1' : '0',
            'ibadah_sholat_lead_minutes' => (string)max(1, min(60, (int)($input['ibadah_sholat_lead_minutes'] ?? 10))),
            'ibadah_dzikir_enabled'      => (!empty($input['ibadah_dzikir_enabled']) && $input['ibadah_dzikir_enabled'] !== '0') ? '1' : '0',
            'ibadah_dzikir_schedules'    => implode(',', self::parseSchedulesString((string)($input['ibadah_dzikir_schedules'] ?? self::DEFAULT_DZIKIR_SCHEDULES), ['08:30', '16:30'])),
            'ibadah_tilawah_enabled'     => (!empty($input['ibadah_tilawah_enabled']) && $input['ibadah_tilawah_enabled'] !== '0') ? '1' : '0',
            'ibadah_tilawah_schedules'   => implode(',', self::parseSchedulesString((string)($input['ibadah_tilawah_schedules'] ?? self::DEFAULT_TILAWAH_SCHEDULES), ['10:30', '19:45'])),
            'ibadah_tadabbur_enabled'    => (!empty($input['ibadah_tadabbur_enabled']) && $input['ibadah_tadabbur_enabled'] !== '0') ? '1' : '0',
            'ibadah_tadabbur_schedules'  => implode(',', self::parseSchedulesString((string)($input['ibadah_tadabbur_schedules'] ?? self::DEFAULT_TADABBUR_SCHEDULES), ['14:00', '20:15'])),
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
     * Parse string jadwal "08:30,16:30" menjadi array HH:MM terurut
     */
    public static function parseSchedulesString(string $raw, array $fallback): array
    {
        $parts = preg_split('/[\s,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
        $valid = [];
        foreach ($parts as $p) {
            $p = str_replace('.', ':', trim($p));
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $p, $m)) {
                $valid[] = sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
            }
        }
        $valid = array_values(array_unique($valid));
        sort($valid);
        return !empty($valid) ? $valid : $fallback;
    }

    /**
     * Ambil jadwal sholat harian Kota Palu (WITA / Kemenag RI) dengan cache file harian
     * dan fallback perhitungan astronomis murni PHP agar selalu akurat meski offline.
     */
    public static function getTodayPrayerTimes(?string $date = null): array
    {
        $date = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) ? $date : date('Y-m-d');
        $cachePath = self::getStorageLogsDir() . DIRECTORY_SEPARATOR . 'jadwal_sholat_palu.json';

        if (is_file($cachePath)) {
            $raw = @file_get_contents($cachePath);
            if ($raw) {
                $cached = json_decode($raw, true);
                if (is_array($cached) && ($cached['date'] ?? '') === $date && !empty($cached['times']['subuh'])) {
                    return $cached['times'];
                }
            }
        }

        // 1. Coba fetch dari Aladhan API (method=20 Kemenag RI) dengan timeout singkat 3 detik
        $times = self::fetchAladhanKemenagTimes($date);

        // 2. Fallback kalkulasi astronomis Kemenag RI untuk Kota Palu
        if ($times === null) {
            $times = self::calculateKemenagPrayerTimes($date, self::DEFAULT_LAT, self::DEFAULT_LNG, self::DEFAULT_TZ_OFFSET);
        }

        @file_put_contents($cachePath, json_encode([
            'date'       => $date,
            'city'       => 'Palu (WITA)',
            'times'      => $times,
            'updated_at' => date('Y-m-d H:i:s'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $times;
    }

    private static function fetchAladhanKemenagTimes(string $date): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        try {
            $dmy = date('d-m-Y', strtotime($date));
            $url = sprintf(
                'https://api.aladhan.com/v1/timings/%s?latitude=%s&longitude=%s&method=20',
                $dmy,
                self::DEFAULT_LAT,
                self::DEFAULT_LNG
            );
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!$resp || $code !== 200) {
                return null;
            }
            $json = json_decode($resp, true);
            $t = $json['data']['timings'] ?? null;
            if (!is_array($t)) {
                return null;
            }
            $extract = static function (?string $val): ?string {
                if (!$val || !preg_match('/(\d{2}:\d{2})/', $val, $m)) {
                    return null;
                }
                return $m[1];
            };
            $mapped = [
                'subuh'   => $extract($t['Fajr'] ?? null),
                'dzuhur'  => $extract($t['Dhuhr'] ?? null),
                'ashar'   => $extract($t['Asr'] ?? null),
                'maghrib' => $extract($t['Maghrib'] ?? null),
                'isya'    => $extract($t['Isha'] ?? null),
            ];
            foreach ($mapped as $v) {
                if ($v === null) {
                    return null;
                }
            }
            return $mapped;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Kalkulasi astronomis waktu sholat (Standar Kemenag RI: Subuh 20°, Isya 18°, Asar Syafi'i, Ihtiyat +2 menit)
     */
    public static function calculateKemenagPrayerTimes(string $date, float $lat, float $lng, float $tz): array
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if ($month <= 2) {
            $year -= 1;
            $month += 12;
        }
        $A = floor($year / 100);
        $B = 2 - $A + floor($A / 4);
        $jd = floor(365.25 * ($year + 4716)) + floor(30.6001 * ($month + 1)) + $day + $B - 1524.5;

        $d = $jd - 2451545.0;
        $g = deg2rad(fmod(357.529 + 0.98560028 * $d, 360.0));
        $q = fmod(280.459 + 0.98564736 * $d, 360.0);
        $L = deg2rad(fmod($q + 1.915 * sin($g) + 0.020 * sin(2 * $g), 360.0));
        $e = deg2rad(23.439 - 0.00000036 * $d);

        $RA = rad2deg(atan2(cos($e) * sin($L), cos($L))) / 15.0;
        $RA = fmod($RA + 24.0, 24.0);
        $decl = asin(sin($e) * sin($L));
        $eqTime = ($q / 15.0) - $RA;
        if ($eqTime > 12.0) $eqTime -= 24.0;
        if ($eqTime < -12.0) $eqTime += 24.0;

        $dhuhrHours = 12.0 + $tz - ($lng / 15.0) - $eqTime;
        $latRad = deg2rad($lat);

        $hourAngle = static function (float $angleDeg) use ($latRad, $decl): float {
            $num = -sin(deg2rad($angleDeg)) - sin($latRad) * sin($decl);
            $den = cos($latRad) * cos($decl);
            $cosVal = max(-1.0, min(1.0, $num / $den));
            return rad2deg(acos($cosVal)) / 15.0;
        };

        $asrAngleDeg = -rad2deg(atan(1.0 / (1.0 + tan(abs($latRad - $decl)))));

        $rawHours = [
            'subuh'   => $dhuhrHours - $hourAngle(20.0),
            'dzuhur'  => $dhuhrHours,
            'ashar'   => $dhuhrHours + $hourAngle($asrAngleDeg),
            'maghrib' => $dhuhrHours + $hourAngle(0.8333),
            'isya'    => $dhuhrHours + $hourAngle(18.0),
        ];

        $formatHours = static function (float $hrs): string {
            $totalMins = (int)round(($hrs * 60.0) + 2.0); // Ihtiyat +2 menit
            $totalMins = (($totalMins % 1440) + 1440) % 1440;
            return sprintf('%02d:%02d', intdiv($totalMins, 60), $totalMins % 60);
        };

        return array_map($formatHours, $rawHours);
    }

    /**
     * Kumpulkan penerima yang menyalakan Web Push beserta ID mutabaah (`guru_id`) dan baris mutabaah hari ini
     */
    private static function getActivePushRecipientsWithMutabaah(string $date): array
    {
        if (!class_exists('WebPushService')) {
            return [];
        }
        WebPushService::ensureTablesExist();
        $db = Database::getInstance();

        $subs = $db->findAll("SELECT * FROM web_push_subscriptions WHERE is_active = 1 ORDER BY id DESC");
        if (empty($subs)) {
            return [];
        }

        // Peta user_id -> pegawai_id bila kolom pegawai_id kosong pada subscription web
        $userIdsToLookup = [];
        foreach ($subs as $s) {
            if (empty($s['pegawai_id']) && !empty($s['user_id'])) {
                $userIdsToLookup[] = (int)$s['user_id'];
            }
        }
        $userToPegawaiMap = [];
        if (!empty($userIdsToLookup)) {
            $userIdsToLookup = array_values(array_unique($userIdsToLookup));
            $ph = implode(',', array_fill(0, count($userIdsToLookup), '?'));
            try {
                $uRows = $db->findAll("SELECT id, email, full_name FROM users WHERE id IN ({$ph})", $userIdsToLookup);
                foreach ($uRows as $ur) {
                    $uid = (int)$ur['id'];
                    $pMatch = null;
                    if (!empty($ur['email'])) {
                        $pMatch = $db->find("SELECT id FROM pegawai WHERE LOWER(email) = LOWER(?) AND is_active = 1 LIMIT 1", [trim((string)$ur['email'])]);
                    }
                    if (!$pMatch && !empty($ur['full_name'])) {
                        $pMatch = $db->find("SELECT id FROM pegawai WHERE LOWER(nama) = LOWER(?) AND is_active = 1 LIMIT 1", [trim((string)$ur['full_name'])]);
                    }
                    if (!empty($pMatch['id'])) {
                        $userToPegawaiMap[$uid] = (int)$pMatch['id'];
                    }
                }
            } catch (\Throwable $e) {}
        }

        // Kelompokkan subscription per akun penerima (pegawai_id utama, fallback user_id)
        $recipients = [];
        foreach ($subs as $sub) {
            $uid = !empty($sub['user_id']) ? (int)$sub['user_id'] : null;
            $pid = !empty($sub['pegawai_id']) ? (int)$sub['pegawai_id'] : ($uid && isset($userToPegawaiMap[$uid]) ? $userToPegawaiMap[$uid] : null);
            $guruId = $pid ?: ($uid ?: 0);
            if ($guruId <= 0) {
                continue;
            }
            $recKey = $pid ? ('p_' . $pid) : ('u_' . $uid);
            if (!isset($recipients[$recKey])) {
                $recipients[$recKey] = [
                    'pegawai_id' => $pid,
                    'user_id'    => $uid,
                    'guru_id'    => $guruId,
                    'subs'       => [],
                ];
            } elseif ($recipients[$recKey]['user_id'] === null && $uid !== null) {
                $recipients[$recKey]['user_id'] = $uid;
            }
            $hash = (string)($sub['endpoint_hash'] ?? hash('sha256', (string)($sub['endpoint'] ?? '')));
            if ($hash !== '') {
                $recipients[$recKey]['subs'][$hash] = $sub;
            }
        }

        if (empty($recipients)) {
            return [];
        }

        // Ambil catatan mutabaah_ibadah_guru hari ini sekaligus
        $mutabaahMap = [];
        try {
            $mRows = $db->findAll("SELECT * FROM mutabaah_ibadah_guru WHERE tanggal = ?", [$date]);
            foreach ($mRows as $mr) {
                $mutabaahMap[(int)$mr['guru_id']] = $mr;
            }
        } catch (\Throwable $e) {}

        foreach ($recipients as &$rec) {
            $gid = (int)$rec['guru_id'];
            $rec['mutabaah'] = $mutabaahMap[$gid] ?? null;
            $rec['subs'] = array_values($rec['subs']);
        }
        unset($rec);

        return array_values($recipients);
    }

    /**
     * Cek apakah topik notifikasi ibadah sudah berhasil dikirim hari ini ke penerima pada slot tertentu
     */
    private static function wasRecipientSent(string $topic, string $date, string $slot, ?int $pegawaiId, ?int $userId): bool
    {
        $db = Database::getInstance();
        $conds = [];
        $params = [$topic, $date, $slot];
        if ($pegawaiId && $pegawaiId > 0) {
            $conds[] = 'pegawai_id = ?';
            $params[] = $pegawaiId;
        }
        if ($userId && $userId > 0) {
            $conds[] = 'user_id = ?';
            $params[] = $userId;
        }
        if (empty($conds)) {
            return false;
        }
        $row = $db->find(
            "SELECT 1 FROM web_push_logs WHERE topic = ? AND tanggal = ? AND slot_waktu = ? AND status = 'success' AND (" . implode(' OR ', $conds) . ") LIMIT 1",
            $params
        );
        return (bool)$row;
    }

    /**
     * Kirim satu notifikasi ibadah ke seluruh subscription penerima + catat web_push_logs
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
            $db = Database::getInstance();
            $db->insert('web_push_logs', [
                'pegawai_id'    => $rec['pegawai_id'] ?: null,
                'user_id'       => $rec['user_id'] ?: null,
                'topic'         => substr($topic, 0, 60),
                'tanggal'       => $date,
                'slot_waktu'    => substr($slot, 0, 15),
                'title'         => substr((string)($payload['title'] ?? 'Portal BIP'), 0, 180),
                'body'          => (string)($payload['body'] ?? ''),
                'url'           => substr((string)($payload['url'] ?? '/mobile/beranda'), 0, 255),
                'status'        => $ok ? 'success' : 'failed',
                'http_code'     => $lastCode ?: null,
                'error_message' => $ok ? null : ($lastErr !== '' ? $lastErr : null),
            ]);
        } catch (\Throwable $e) {
            error_log('IbadahReminderService log error: ' . $e->getMessage());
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
                        ['topic' => $topic, 'tanggal' => $date, 'slot_waktu' => $slot, 'pegawai_id' => !empty($rec['pegawai_id']) ? (int)$rec['pegawai_id'] : null]
                    );
                    $sent += (int)($fcmRes['sent'] ?? 0);
                    $failed += (int)($fcmRes['failed'] ?? 0);
                    if (!empty($fcmRes['sent'])) {
                        $ok = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('IbadahReminderService FCM mirror error: ' . $e->getMessage());
        }

        return ['success' => $ok, 'sent' => $sent, 'failed' => $failed];
    }

    /**
     * Jalankan evaluasi & pengiriman otomatis pengingat Sholat (-10 menit), Dzikir, Tilawah, dan Tadabbur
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

        if (!$force && ($settings['ibadah_reminder_enabled'] ?? '1') !== '1') {
            return [
                'success' => true,
                'skipped' => true,
                'reason'  => 'Pengingat otomatis Ibadah Harian sedang dinonaktifkan.',
                'sent'    => 0,
            ];
        }

        $recipients = self::getActivePushRecipientsWithMutabaah($date);
        if (empty($recipients)) {
            return [
                'success' => true,
                'skipped' => true,
                'reason'  => 'Belum ada perangkat aktif yang menyalakan Push Notification.',
                'sent'    => 0,
            ];
        }

        $nowTs = time();
        $nowHi = date('H:i', $nowTs);
        $baseUrl = $settings['effective_base_url'];
        $iconUrl = $baseUrl . '/public/images/pwa/icon-192.png';
        $badgeUrl = $baseUrl . '/public/images/pwa/badge-96.png';
        $prayerTimes = self::getTodayPrayerTimes($date);
        $leadMin = (int)($settings['lead_minutes'] ?? 10);

        $dispatched = [
            'sholat'   => 0,
            'dzikir'   => 0,
            'tilawah'  => 0,
            'tadabbur' => 0,
        ];

        // 1. Pengingat Sholat: 10 menit sebelum masuk waktu sholat (window hingga +5 menit setelah adzan)
        if (($onlyCategory === null || $onlyCategory === 'sholat') && ($settings['ibadah_sholat_enabled'] ?? '1') === '1') {
            $targetPrayer = null;
            foreach (self::PRAYER_LABELS as $key => $label) {
                $pHi = $prayerTimes[$key] ?? null;
                if (!$pHi) continue;
                $pTs = strtotime($date . ' ' . $pHi . ':00');
                $startWin = $pTs - ($leadMin * 60);
                $endWin = $pTs + 300;
                if (($nowTs >= $startWin && $nowTs <= $endWin) || ($force && $nowTs <= $endWin)) {
                    $targetPrayer = ['key' => $key, 'label' => $label, 'time' => $pHi, 'slot' => date('H:i', $startWin)];
                    break;
                }
            }
            if ($force && $targetPrayer === null && $onlyCategory === 'sholat') {
                // Jika uji paksa di luar jendela sholat, pilih waktu sholat terdekat berikutnya
                foreach (self::PRAYER_LABELS as $key => $label) {
                    $pHi = $prayerTimes[$key] ?? '12:00';
                    if ($pHi >= $nowHi) {
                        $targetPrayer = ['key' => $key, 'label' => $label, 'time' => $pHi, 'slot' => $nowHi];
                        break;
                    }
                }
                if ($targetPrayer === null) {
                    $targetPrayer = ['key' => 'isya', 'label' => 'Isya', 'time' => $prayerTimes['isya'] ?? '19:15', 'slot' => $nowHi];
                }
            }

            if ($targetPrayer !== null) {
                $topic = 'ibadah_sholat_' . $targetPrayer['key'];
                $slotVal = $targetPrayer['slot'];
                foreach ($recipients as $rec) {
                    $mRow = $rec['mutabaah'];
                    if (!$force && !empty($mRow['sholat_' . $targetPrayer['key']])) {
                        continue;
                    }
                    if (!$force && self::wasRecipientSent($topic, $date, $slotVal, $rec['pegawai_id'], $rec['user_id'])) {
                        continue;
                    }
                    $payload = [
                        'title'       => "🕌 {$leadMin} Menit Lagi Sholat {$targetPrayer['label']}",
                        'body'        => "Waktu Sholat {$targetPrayer['label']} ({$targetPrayer['time']} WITA) sebentar lagi masuk. Yuk bersiap menunaikan sholat!",
                        'url'         => $baseUrl . '/mobile/beranda',
                        'tag'         => "ibadah-sholat-{$targetPrayer['key']}-{$date}",
                        'pakai_suara' => true,
                        'icon'        => $iconUrl,
                        'badge'       => $badgeUrl,
                    ];
                    $res = self::sendToRecipient($rec, $payload, $topic, $date, $slotVal);
                    if (!empty($res['success'])) {
                        $dispatched['sholat']++;
                    }
                }
            }
        }

        // 2. Pengingat Dzikir, Tilawah, dan Tadabbur (jika belum centang)
        $dailyHabits = [
            'dzikir' => [
                'enabled'   => ($settings['ibadah_dzikir_enabled'] ?? '1') === '1',
                'schedules' => $settings['dzikir_schedules_array'],
                'topic'     => 'ibadah_dzikir',
                'title'     => '📿 Pengingat Dzikir Harian',
                'body'      => 'Kau belum dzikir hari ini, yuk berdzikir',
                'url'       => $baseUrl . '/mobile/dzikir',
                'is_done'   => static fn(?array $m): bool => !empty($m['dzikir_istighfar']) || !empty($m['dzikir_sholawat']),
            ],
            'tilawah' => [
                'enabled'   => ($settings['ibadah_tilawah_enabled'] ?? '1') === '1',
                'schedules' => $settings['tilawah_schedules_array'],
                'topic'     => 'ibadah_tilawah',
                'title'     => '📖 Pengingat Tilawah Al-Qur\'an',
                'body'      => 'Kamu belum tilawah hari ini, yuk tilawah',
                'url'       => $baseUrl . '/mobile/quran',
                'is_done'   => static fn(?array $m): bool => !empty($m['tilawah_checked']),
            ],
            'tadabbur' => [
                'enabled'   => ($settings['ibadah_tadabbur_enabled'] ?? '1') === '1',
                'schedules' => $settings['tadabbur_schedules_array'],
                'topic'     => 'ibadah_tadabbur',
                'title'     => '🌿 Pengingat Tadabbur Harian',
                'body'      => 'Kamu belum tadabbur hari ini, yuk tadabbur',
                'url'       => $baseUrl . '/mobile/beranda',
                'is_done'   => static fn(?array $m): bool => !empty($m['tadabbur_checked']),
            ],
        ];

        foreach ($dailyHabits as $hKey => $cfg) {
            if ($onlyCategory !== null && $onlyCategory !== $hKey) {
                continue;
            }
            if (!$force && !$cfg['enabled']) {
                continue;
            }

            $dueSlot = null;
            foreach ($cfg['schedules'] as $sc) {
                $scTs = strtotime($date . ' ' . $sc . ':00');
                if ($nowTs >= $scTs && $nowTs <= ($scTs + 1200)) { // Jendela 20 menit sejak jadwal tiba
                    $dueSlot = $sc;
                }
            }
            if ($force && $dueSlot === null) {
                $dueSlot = $nowHi;
            }
            if ($dueSlot === null) {
                continue;
            }

            foreach ($recipients as $rec) {
                $mRow = $rec['mutabaah'];
                if (!$force && ($cfg['is_done'])($mRow)) {
                    continue;
                }
                if (!$force && self::wasRecipientSent($cfg['topic'], $date, $dueSlot, $rec['pegawai_id'], $rec['user_id'])) {
                    continue;
                }
                $payload = [
                    'title'       => $cfg['title'],
                    'body'        => $cfg['body'],
                    'url'         => $cfg['url'],
                    'tag'         => "ibadah-{$hKey}-{$date}-{$dueSlot}",
                    'pakai_suara' => true,
                    'icon'        => $iconUrl,
                    'badge'       => $badgeUrl,
                ];
                $res = self::sendToRecipient($rec, $payload, $cfg['topic'], $date, $dueSlot);
                if (!empty($res['success'])) {
                    $dispatched[$hKey]++;
                }
            }
        }

        $totalSent = array_sum($dispatched);
        return [
            'success'        => true,
            'skipped'        => false,
            'trigger_source' => $triggerSource,
            'date'           => $date,
            'time_wita'      => $nowHi,
            'sent'           => $totalSent,
            'breakdown'      => $dispatched,
            'prayer_times'   => $prayerTimes,
            'message'        => $totalSent > 0
                ? "Pengingat Ibadah terkirim ke {$totalSent} penerima (Sholat: {$dispatched['sholat']}, Dzikir: {$dispatched['dzikir']}, Tilawah: {$dispatched['tilawah']}, Tadabbur: {$dispatched['tadabbur']})."
                : 'Tidak ada pengingat ibadah yang jatuh tempo atau seluruh penerima sudah mengisi.',
        ];
    }

    /**
     * Auto-check ringan yang dipanggil di shutdown hook web request
     */
    public static function autoDispatchIfNeeded(): ?array
    {
        try {
            $nowHi = date('H:i');
            if ($nowHi < '04:00' || $nowHi > '22:30') {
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

            if (($lockData['date'] ?? '') === $today && ($nowTs - (int)($lockData['last_check_ts'] ?? 0)) < 25) {
                return null;
            }

            $lockData['date'] = $today;
            $lockData['last_check_ts'] = $nowTs;
            @file_put_contents($lockFile, json_encode($lockData));

            return self::runScheduledDispatch($today, 'auto_scheduler', false, null);
        } catch (\Throwable $e) {
            error_log('IbadahReminderService::autoDispatchIfNeeded error: ' . $e->getMessage());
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
        return self::getStorageLogsDir() . DIRECTORY_SEPARATOR . 'ibadah_autocheck.json';
    }

    public static function clearAutoCheckLock(): void
    {
        $lockFile = self::getAutoCheckLockPath();
        if (is_file($lockFile)) {
            @unlink($lockFile);
        }
    }
}
