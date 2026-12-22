<?php
/**
 * FcmNativeService — Pure PHP Firebase Cloud Messaging (HTTP v1) Engine
 *
 * Fitur:
 * - Zero external Composer dependency (menggunakan ekstensi bawaan PHP: openssl + curl)
 * - Membaca Service Account JSON dari `storage/firebase-service-account.json`
 *   (fallback: tabel `settings` key `fcm_service_account_json`)
 * - Auto-cache OAuth2 access token di `storage/cache/fcm_oauth_token.json` (TTL 50 menit)
 * - Mengirim push native dengan channel Android `grow_one_channel` + suara `grow_one` (res/raw/grow_one.mp3)
 *   agar berbunyi "Grow One" real-time walau aplikasi ditutup & layar terkunci
 */
class FcmNativeService
{
    private static bool $tablesEnsured = false;

    public static function ensureTablesExist(): void
    {
        if (self::$tablesEnsured) {
            return;
        }
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('native_push_tokens', 'v1')) {
            self::$tablesEnsured = true;
            return;
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `native_push_tokens` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT(11) DEFAULT NULL,
                    `pegawai_id` INT(11) DEFAULT NULL,
                    `token` VARCHAR(512) NOT NULL,
                    `token_hash` CHAR(64) NOT NULL,
                    `platform` ENUM('android', 'ios') NOT NULL DEFAULT 'android',
                    `device_info` VARCHAR(255) DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    `last_sent_at` DATETIME DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_native_token_hash` (`token_hash`),
                    KEY `idx_native_user` (`user_id`, `is_active`),
                    KEY `idx_native_pegawai` (`pegawai_id`, `is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            self::$tablesEnsured = true;
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('native_push_tokens', 'v1');
            }
        } catch (\Throwable $e) {
            error_log('FcmNativeService ensureTablesExist error: ' . $e->getMessage());
        }
    }

    public static function getServiceAccountConfig(): ?array
    {
        $raw = '';
        $filePath = BASE_PATH . '/storage/firebase-service-account.json';
        if (is_file($filePath)) {
            $raw = (string)@file_get_contents($filePath);
        }

        if (trim($raw) === '') {
            try {
                $row = Database::getInstance()->find(
                    "SELECT setting_value FROM settings WHERE setting_key = 'fcm_service_account_json' LIMIT 1"
                );
                if (!empty($row['setting_value'])) {
                    $raw = (string)$row['setting_value'];
                }
            } catch (\Throwable $e) {}
        }

        if (trim($raw) === '') {
            return null;
        }

        $json = json_decode($raw, true);
        if (!is_array($json)) {
            return null;
        }

        $projectId = trim((string)($json['project_id'] ?? ''));
        $clientEmail = trim((string)($json['client_email'] ?? ''));
        $privateKey = trim((string)($json['private_key'] ?? ''));
        if ($projectId === '' || $clientEmail === '' || $privateKey === '') {
            return null;
        }

        return [
            'project_id'   => $projectId,
            'client_email' => $clientEmail,
            'private_key'  => $privateKey,
            'token_uri'    => trim((string)($json['token_uri'] ?? 'https://oauth2.googleapis.com/token')) ?: 'https://oauth2.googleapis.com/token',
        ];
    }

    public static function isConfigured(): bool
    {
        return self::getServiceAccountConfig() !== null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function getAccessToken(array $sa): string
    {
        $cacheDir = BASE_PATH . '/storage/cache';
        $cacheFile = $cacheDir . '/fcm_oauth_token.json';
        $now = time();

        if (is_file($cacheFile)) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
            if (
                is_array($cached)
                && !empty($cached['access_token'])
                && ($cached['project_id'] ?? '') === $sa['project_id']
                && (int)($cached['expires_at'] ?? 0) > ($now + 60)
            ) {
                return (string)$cached['access_token'];
            }
        }

        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = self::base64UrlEncode(json_encode([
            'iss'   => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => $sa['token_uri'],
            'iat'   => $now,
            'exp'   => $now + 3600,
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;
        $privKey = openssl_pkey_get_private($sa['private_key']);
        if (!$privKey) {
            throw new \RuntimeException('Private key Firebase Service Account tidak valid.');
        }

        $signature = '';
        if (!openssl_sign($signingInput, $signature, $privKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Gagal menandatangani JWT OAuth2 Firebase.');
        }

        $jwt = $signingInput . '.' . self::base64UrlEncode($signature);

        $ch = curl_init($sa['token_uri']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            throw new \RuntimeException('cURL OAuth2 error: ' . $curlErr);
        }

        $data = json_decode((string)$resp, true);
        if ($httpCode < 200 || $httpCode >= 300 || empty($data['access_token'])) {
            throw new \RuntimeException('Gagal memperoleh OAuth2 token FCM (HTTP ' . $httpCode . ').');
        }

        $accessToken = (string)$data['access_token'];
        $ttl = min(3000, max(300, (int)($data['expires_in'] ?? 3600) - 300));

        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents($cacheFile, json_encode([
            'project_id'   => $sa['project_id'],
            'access_token' => $accessToken,
            'expires_at'   => $now + $ttl,
        ]));

        return $accessToken;
    }

    public static function registerToken(
        ?int $userId,
        ?int $pegawaiId,
        string $token,
        string $platform = 'android',
        string $deviceInfo = ''
    ): array {
        self::ensureTablesExist();

        $token = trim($token);
        if ($token === '') {
            return ['success' => false, 'message' => 'Token FCM tidak boleh kosong.'];
        }
        $platform = strtolower(trim($platform)) === 'ios' ? 'ios' : 'android';
        $hash = hash('sha256', $token);
        $info = substr(trim($deviceInfo), 0, 250);

        $db = Database::getInstance();
        $existing = $db->find("SELECT id, user_id, pegawai_id FROM native_push_tokens WHERE token_hash = ? LIMIT 1", [$hash]);

        $finalUserId = ($userId && $userId > 0) ? $userId : (!empty($existing['user_id']) ? (int)$existing['user_id'] : null);
        $finalPegawaiId = ($pegawaiId && $pegawaiId > 0) ? $pegawaiId : (!empty($existing['pegawai_id']) ? (int)$existing['pegawai_id'] : null);

        if ($finalPegawaiId === null && $finalUserId !== null) {
            try {
                $uRow = $db->find("SELECT email, full_name FROM users WHERE id = ? LIMIT 1", [$finalUserId]);
                if ($uRow) {
                    $pegMatch = null;
                    if (!empty($uRow['email'])) {
                        $pegMatch = $db->find("SELECT id FROM pegawai WHERE LOWER(email) = LOWER(?) AND is_active = 1 LIMIT 1", [trim((string)$uRow['email'])]);
                    }
                    if (!$pegMatch && !empty($uRow['full_name'])) {
                        $pegMatch = $db->find("SELECT id FROM pegawai WHERE LOWER(nama) = LOWER(?) AND is_active = 1 LIMIT 1", [trim((string)$uRow['full_name'])]);
                    }
                    if (!empty($pegMatch['id'])) {
                        $finalPegawaiId = (int)$pegMatch['id'];
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($existing) {
            $db->query("
                UPDATE native_push_tokens
                SET user_id = ?, pegawai_id = ?, token = ?, platform = ?, device_info = ?, is_active = 1, updated_at = NOW()
                WHERE id = ?
            ", [$finalUserId, $finalPegawaiId, $token, $platform, $info, (int)$existing['id']]);
        } else {
            $db->query("
                INSERT INTO native_push_tokens (user_id, pegawai_id, token, token_hash, platform, device_info, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ", [$finalUserId, $finalPegawaiId, $token, $hash, $platform, $info]);
        }

        return ['success' => true, 'message' => 'Token push native berhasil didaftarkan.'];
    }

    public static function unregisterToken(string $token, ?int $userId = null): bool
    {
        self::ensureTablesExist();
        $token = trim($token);
        $db = Database::getInstance();

        if ($token !== '') {
            $hash = hash('sha256', $token);
            $db->query("UPDATE native_push_tokens SET is_active = 0, updated_at = NOW() WHERE token_hash = ?", [$hash]);
            return true;
        }
        if ($userId && $userId > 0) {
            $db->query("UPDATE native_push_tokens SET is_active = 0, updated_at = NOW() WHERE user_id = ?", [$userId]);
            return true;
        }
        return false;
    }

    public static function sendToToken(array $tokenRow, array $payload, array $sa, string $accessToken): array
    {
        $fcmToken = trim((string)($tokenRow['token'] ?? ''));
        if ($fcmToken === '') {
            return ['success' => false, 'http_code' => 0, 'message' => 'Token FCM kosong.'];
        }

        $title = (string)($payload['title'] ?? 'Portal BIP');
        $body = (string)($payload['body'] ?? 'Anda memiliki pemberitahuan baru.');
        $url = (string)($payload['url'] ?? '/mobile/notifikasi');
        $notifId = (string)(int)($payload['notif_id'] ?? 0);
        $tag = (string)($payload['tag'] ?? ('portal-bip-' . time()));
        $isSilent = isset($payload['pakai_suara']) && (
            $payload['pakai_suara'] === false || $payload['pakai_suara'] === 0 || $payload['pakai_suara'] === '0'
        );

        $androidNotif = [
            'channel_id'            => $isSilent ? 'silent_channel' : 'grow_one_channel',
            'notification_priority' => 'PRIORITY_MAX',
            'visibility'            => 'PUBLIC',
            'tag'                   => $tag,
        ];
        if (!$isSilent) {
            $androidNotif['sound'] = 'grow_one';
        } else {
            $androidNotif['default_sound'] = false;
        }

        $aps = [
            'alert' => [
                'title' => $title,
                'body'  => $body,
            ],
        ];
        if (!$isSilent) {
            $aps['sound'] = 'grow_one.wav';
        }

        $message = [
            'message' => [
                'token'        => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => [
                    'url'      => $url,
                    'notif_id' => $notifId,
                    'tag'      => $tag,
                    'sound'    => $isSilent ? 'silent' : 'grow_one',
                ],
                'android' => [
                    'priority'     => 'HIGH',
                    'notification' => $androidNotif,
                ],
                'apns' => [
                    'headers' => ['apns-priority' => '10'],
                    'payload' => ['aps' => $aps],
                ],
            ],
        ];

        $endpoint = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send';
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=utf-8',
                'Authorization: Bearer ' . $accessToken,
            ],
        ]);

        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            return ['success' => false, 'http_code' => $httpCode, 'message' => 'cURL error: ' . $curlErr];
        }

        $db = Database::getInstance();
        if ($httpCode >= 200 && $httpCode < 300) {
            if (!empty($tokenRow['id'])) {
                $db->query("UPDATE native_push_tokens SET last_sent_at = NOW() WHERE id = ?", [(int)$tokenRow['id']]);
            }
            return ['success' => true, 'http_code' => $httpCode, 'message' => 'Terkirim (FCM)'];
        }

        $respStr = (string)$resp;
        $isUnregistered = ($httpCode === 404) || (stripos($respStr, 'UNREGISTERED') !== false);
        if ($isUnregistered && !empty($tokenRow['id'])) {
            $db->query("UPDATE native_push_tokens SET is_active = 0, updated_at = NOW() WHERE id = ?", [(int)$tokenRow['id']]);
            return ['success' => false, 'http_code' => $httpCode, 'expired' => true, 'message' => 'Token FCM sudah tidak aktif (UNREGISTERED).'];
        }

        return [
            'success'   => false,
            'http_code' => $httpCode,
            'message'   => 'FCM HTTP ' . $httpCode . (trim($respStr) !== '' ? ': ' . substr(trim($respStr), 0, 180) : ''),
        ];
    }

    public static function sendToTargets(array $userIds, array $pegawaiIds, array $payload, array $meta = []): array
    {
        $sa = self::getServiceAccountConfig();
        if ($sa === null) {
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'total_devices' => 0, 'configured' => false];
        }

        self::ensureTablesExist();
        $uIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn($v) => $v > 0)));
        $pIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));

        if (empty($uIds) && empty($pIds)) {
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'total_devices' => 0, 'configured' => true];
        }

        $db = Database::getInstance();
        $conds = [];
        $params = [];
        if (!empty($uIds)) {
            $ph = implode(',', array_fill(0, count($uIds), '?'));
            $conds[] = "user_id IN ({$ph})";
            $params = array_merge($params, $uIds);
        }
        if (!empty($pIds)) {
            $ph = implode(',', array_fill(0, count($pIds), '?'));
            $conds[] = "pegawai_id IN ({$ph})";
            $params = array_merge($params, $pIds);
        }

        $rows = $db->findAll(
            "SELECT * FROM native_push_tokens WHERE is_active = 1 AND (" . implode(' OR ', $conds) . ") ORDER BY id DESC",
            $params
        );

        $uniqueTokens = [];
        foreach ($rows as $row) {
            $hash = (string)($row['token_hash'] ?? '');
            if ($hash === '' && !empty($row['token'])) {
                $hash = hash('sha256', (string)$row['token']);
            }
            if ($hash !== '' && !isset($uniqueTokens[$hash])) {
                $uniqueTokens[$hash] = $row;
            }
        }

        if (empty($uniqueTokens)) {
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'total_devices' => 0, 'configured' => true];
        }

        try {
            $accessToken = self::getAccessToken($sa);
        } catch (\Throwable $e) {
            error_log('FcmNativeService getAccessToken error: ' . $e->getMessage());
            return ['success' => false, 'sent' => 0, 'failed' => count($uniqueTokens), 'total_devices' => count($uniqueTokens), 'message' => $e->getMessage(), 'configured' => true];
        }

        $sent = 0;
        $failed = 0;
        $lastCode = 0;
        $lastErr = '';
        $devices = [];

        foreach ($uniqueTokens as $tokenRow) {
            $res = self::sendToToken($tokenRow, $payload, $sa, $accessToken);
            $lastCode = (int)($res['http_code'] ?? 0);
            $devices[] = [
                'provider'  => (($tokenRow['platform'] ?? 'android') === 'ios') ? 'iPhone Native (APNs/FCM)' : 'Android Native (FCM)',
                'http_code' => $lastCode,
                'success'   => !empty($res['success']),
                'expired'   => !empty($res['expired']),
                'message'   => (string)($res['message'] ?? ''),
            ];
            if (!empty($res['success'])) {
                $sent++;
            } else {
                $failed++;
                $lastErr = (string)($res['message'] ?? 'Gagal kirim FCM');
            }
        }

        $ok = ($sent > 0);
        try {
            $db->insert('web_push_logs', [
                'pegawai_id'    => !empty($meta['pegawai_id']) ? (int)$meta['pegawai_id'] : null,
                'user_id'       => !empty($meta['created_by']) ? (int)$meta['created_by'] : (!empty($meta['user_id']) ? (int)$meta['user_id'] : null),
                'topic'         => substr((string)($meta['topic'] ?? 'native_fcm'), 0, 60),
                'tanggal'       => (string)($meta['tanggal'] ?? date('Y-m-d')),
                'slot_waktu'    => substr((string)($meta['slot_waktu'] ?? date('H:i')), 0, 15),
                'title'         => substr((string)($payload['title'] ?? 'Portal BIP'), 0, 180),
                'body'          => (string)($payload['body'] ?? ''),
                'url'           => substr((string)($payload['url'] ?? '/mobile/notifikasi'), 0, 255),
                'status'        => $ok ? 'success' : 'failed',
                'http_code'     => $lastCode ?: null,
                'error_message' => $ok ? null : ($lastErr !== '' ? $lastErr : null),
            ]);
        } catch (\Throwable $e) {
            error_log('FcmNativeService log error: ' . $e->getMessage());
        }

        return [
            'success'       => $ok,
            'sent'          => $sent,
            'failed'        => $failed,
            'total_devices' => count($uniqueTokens),
            'devices'       => $devices,
            'configured'    => true,
            'message'       => $ok
                ? "Push native terkirim ke {$sent} perangkat."
                : ('Gagal kirim push native: ' . ($lastErr ?: 'unknown error')),
        ];
    }
}
