<?php
/**
 * PembayaranWaService - Layanan WA Gateway Independen Khusus Modul Pembayaran Siswa
 * Portal BIP (Group Keuangan)
 *
 * Berjalan pada server terpisah (wa-server-keuangan, default Port 8002)
 * dengan tabel konfigurasi & log tersendiri — 100% terpisah dari WA Gateway Pengaturan Sistem.
 */

class PembayaranWaService
{
    public const LOCAL_SERVER_PORT = 8002;
    public const LOCAL_SERVER_URL  = 'http://127.0.0.1:8002';

    private static bool $schemaChecked = false;

    private static function db(): Database
    {
        return Database::getInstance();
    }

    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('pembayaran_wa', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_wa_settings` (
                    `setting_key` VARCHAR(80) NOT NULL,
                    `setting_value` TEXT DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`setting_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_wa_logs` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `batch_id` BIGINT UNSIGNED DEFAULT NULL,
                    `item_id` BIGINT UNSIGNED DEFAULT NULL,
                    `id_pembayaran` VARCHAR(100) DEFAULT NULL,
                    `phone_number` VARCHAR(30) NOT NULL,
                    `message` TEXT NOT NULL,
                    `status` ENUM('success','failed','pending') NOT NULL DEFAULT 'pending',
                    `response_data` TEXT DEFAULT NULL,
                    `sent_by` BIGINT UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pwl_batch` (`batch_id`),
                    KEY `idx_pwl_status` (`status`),
                    KEY `idx_pwl_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $defaults = [
                'enabled'       => '1',
                'provider'      => 'self_hosted',
                'server_name'   => 'WA Gateway Keuangan BIP',
                'api_url'       => self::LOCAL_SERVER_URL,
                'api_key'       => '',
                'delay_seconds' => '2',
                'footer_note'   => 'Pesan resmi Bagian Keuangan Yayasan Bina Insan Palu.',
            ];
            $stmt = $pdo->prepare("INSERT IGNORE INTO `pembayaran_wa_settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
            foreach ($defaults as $k => $v) {
                $stmt->execute([$k, $v]);
            }
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('pembayaran_wa', 'v1');
            }
        } catch (Throwable $e) {
            error_log('PembayaranWaService::ensureSchema error: ' . $e->getMessage());
        }
    }

    public static function getSettings(): array
    {
        self::ensureSchema();
        $defaults = [
            'enabled'       => '1',
            'provider'      => 'self_hosted',
            'server_name'   => 'WA Gateway Keuangan BIP',
            'api_url'       => self::LOCAL_SERVER_URL,
            'api_key'       => '',
            'delay_seconds' => '2',
            'footer_note'   => 'Pesan resmi Bagian Keuangan Yayasan Bina Insan Palu.',
        ];
        try {
            foreach (self::db()->findAll("SELECT setting_key, setting_value FROM `pembayaran_wa_settings`") as $r) {
                $defaults[$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {}

        if (trim($defaults['api_url']) === '') {
            $defaults['api_url'] = self::LOCAL_SERVER_URL;
        }
        return $defaults;
    }

    public static function saveSettings(array $data): void
    {
        self::ensureSchema();
        $allowedProviders = ['self_hosted', 'fonnte', 'wablas', 'custom'];
        $provider = strtolower(trim((string)($data['provider'] ?? 'self_hosted')));
        if (!in_array($provider, $allowedProviders, true)) {
            $provider = 'self_hosted';
        }

        $apiUrl = trim((string)($data['api_url'] ?? ''));
        if ($apiUrl === '') {
            $apiUrl = match ($provider) {
                'fonnte' => 'https://api.fonnte.com/send',
                'wablas' => 'https://phone.wablas.com/api/send-message',
                default  => self::LOCAL_SERVER_URL,
            };
        }

        $values = [
            'enabled'       => !empty($data['enabled']) ? '1' : '0',
            'provider'      => $provider,
            'server_name'   => mb_substr(trim((string)($data['server_name'] ?? 'WA Gateway Keuangan BIP')) ?: 'WA Gateway Keuangan BIP', 0, 100),
            'api_url'       => mb_substr($apiUrl, 0, 255),
            'api_key'       => trim((string)($data['api_key'] ?? '')),
            'delay_seconds' => (string)max(0, min(30, (int)($data['delay_seconds'] ?? 2))),
            'footer_note'   => mb_substr(trim((string)($data['footer_note'] ?? '')), 0, 255),
        ];

        $pdo = self::db()->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO `pembayaran_wa_settings` (`setting_key`, `setting_value`)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `updated_at` = NOW()
        ");
        foreach ($values as $k => $v) {
            $stmt->execute([$k, $v]);
        }
    }

    public static function formatPhone(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        if ($clean === '' || $clean === '0') {
            return '';
        }
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }
        return strlen($clean) >= 9 ? $clean : '';
    }

    private static function getSelfHostedBaseUrl(): string
    {
        $cfg = self::getSettings();
        $url = rtrim(trim((string)($cfg['api_url'] ?? self::LOCAL_SERVER_URL)), '/');
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return self::LOCAL_SERVER_URL;
        }
        return preg_replace('#/api/(send|status|qr|logout)$#i', '', $url);
    }

    public static function checkConnection(): array
    {
        $cfg = self::getSettings();
        $provider = strtolower(trim((string)($cfg['provider'] ?? 'self_hosted')));
        $serverName = $cfg['server_name'] ?: 'WA Gateway Keuangan BIP';

        if ($provider === 'self_hosted') {
            return self::checkLocalServerStatus();
        }

        if (($cfg['enabled'] ?? '1') !== '1') {
            return [
                'connected'     => false,
                'status'        => 'disabled',
                'server_online' => false,
                'server_name'   => $serverName,
                'provider'      => strtoupper($provider),
                'phone'         => null,
                'has_qr'        => false,
                'message'       => "Server {$serverName} dalam status NONAKTIF.",
            ];
        }

        if ($provider === 'fonnte') {
            if (trim($cfg['api_key']) === '') {
                return [
                    'connected'     => false,
                    'status'        => 'disconnected',
                    'server_online' => true,
                    'server_name'   => $serverName,
                    'provider'      => 'Fonnte',
                    'phone'         => null,
                    'has_qr'        => false,
                    'message'       => 'API Key Fonnte belum diisi.',
                ];
            }
            $ch = curl_init('https://api.fonnte.com/device');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_HTTPHEADER     => ['Authorization: ' . trim($cfg['api_key'])],
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            $data = json_decode((string)$resp, true);
            $ok = ($code === 200 && is_array($data) && !empty($data['status']));
            return [
                'connected'     => $ok,
                'status'        => $ok ? 'connected' : 'disconnected',
                'server_online' => true,
                'server_name'   => $serverName,
                'provider'      => 'Fonnte',
                'phone'         => $data['device'] ?? ($data['sender'] ?? null),
                'has_qr'        => false,
                'message'       => $ok ? 'Terhubung ke Fonnte!' : 'Gagal memverifikasi perangkat Fonnte.',
            ];
        }

        return [
            'connected'     => true,
            'status'        => 'connected',
            'server_online' => true,
            'server_name'   => $serverName,
            'provider'      => ucfirst($provider),
            'phone'         => null,
            'has_qr'        => false,
            'message'       => "Mode {$provider} siap mengirim via {$cfg['api_url']}.",
        ];
    }

    public static function checkLocalServerStatus(): array
    {
        $cfg = self::getSettings();
        $serverName = $cfg['server_name'] ?: 'WA Gateway Keuangan BIP';
        $baseUrl = self::getSelfHostedBaseUrl();

        $ch = curl_init($baseUrl . '/api/status');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 2,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        unset($ch);

        if ($code === 200 && !empty($resp)) {
            $data = json_decode((string)$resp, true);
            if (is_array($data)) {
                $status = (string)($data['status'] ?? 'unknown');
                $connected = ($status === 'connected');
                $phone = $data['phone'] ?? null;
                $msg = match ($status) {
                    'connected'    => "Terhubung! Nomor +{$phone} aktif pada {$serverName}.",
                    'qr_ready'     => 'QR Code siap di-scan menggunakan WhatsApp Bagian Keuangan.',
                    'connecting'   => 'Sedang menghubungkan ke WhatsApp...',
                    'disconnected' => 'Perangkat terputus. QR Code baru sedang disiapkan.',
                    default        => "Status server: {$status}",
                };
                return [
                    'connected'     => $connected,
                    'status'        => $status,
                    'server_online' => true,
                    'server_name'   => $serverName,
                    'provider'      => 'Self-Hosted Khusus Keuangan (Port ' . self::LOCAL_SERVER_PORT . ')',
                    'phone'         => $phone,
                    'name'          => $data['name'] ?? $serverName,
                    'has_qr'        => !empty($data['has_qr']),
                    'message'       => $msg,
                    'raw'           => $data,
                ];
            }
        }

        return [
            'connected'     => false,
            'status'        => 'offline',
            'server_online' => false,
            'server_name'   => $serverName,
            'provider'      => 'Self-Hosted Khusus Keuangan (Port ' . self::LOCAL_SERVER_PORT . ')',
            'phone'         => null,
            'name'          => null,
            'has_qr'        => false,
            'message'       => "Server {$serverName} belum aktif pada {$baseUrl}.",
            'raw'           => ['error' => $err ?: 'Connection refused'],
        ];
    }

    public static function getLocalQrCode(): array
    {
        $baseUrl = self::getSelfHostedBaseUrl();
        $ch = curl_init($baseUrl . '/api/qr');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($code === 200 && !empty($resp)) {
            $data = json_decode((string)$resp, true);
            if (is_array($data)) {
                return $data;
            }
        }
        return [
            'success' => false,
            'status'  => 'offline',
            'message' => 'Server WA Gateway Keuangan offline atau belum siap.',
        ];
    }

    public static function logoutLocalServer(): array
    {
        $baseUrl = self::getSelfHostedBaseUrl();
        $ch = curl_init($baseUrl . '/api/logout');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '{}',
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 5,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($code === 200 && !empty($resp)) {
            $data = json_decode((string)$resp, true);
            if (is_array($data)) {
                return $data;
            }
        }
        return ['success' => false, 'message' => 'Gagal menghubungi server WA Keuangan untuk logout.'];
    }

    public static function startLocalServer(): array
    {
        $status = self::checkLocalServerStatus();
        if (!empty($status['server_online'])) {
            return ['success' => true, 'message' => 'Server WA Gateway Keuangan (Port 8002) sudah berjalan aktif.'];
        }

        $serverDir = realpath(BASE_PATH . '/wa-server-keuangan');
        if (!$serverDir || !file_exists($serverDir . '/server.js')) {
            return ['success' => false, 'message' => 'Folder wa-server-keuangan tidak ditemukan.'];
        }

        try {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $vbs = $serverDir . '/start-background.vbs';
                if (file_exists($vbs)) {
                    pclose(popen('wscript "' . $vbs . '"', 'r'));
                } else {
                    pclose(popen('cd /d "' . $serverDir . '" && start /B node server.js >nul 2>&1', 'r'));
                }
            } else {
                // Jalankan detached agar tidak pernah memblokir worker PHP-FPM / memicu 502 Bad Gateway
                $logFile = BASE_PATH . '/storage/logs/wa-keuangan.log';
                $cmd = 'cd ' . escapeshellarg($serverDir) . ' && nohup env PORT=' . self::LOCAL_SERVER_PORT . ' node server.js >> ' . escapeshellarg($logFile) . ' 2>&1 < /dev/null &';
                pclose(popen($cmd, 'r'));
            }

            usleep(1600000);
            $after = self::checkLocalServerStatus();
            if (!empty($after['server_online'])) {
                return ['success' => true, 'message' => 'Server WA Gateway Keuangan berhasil dijalankan di Port 8002!'];
            }
            return ['success' => true, 'message' => 'Perintah start dikirim. Server sedang inisialisasi, tunggu beberapa detik lalu segarkan QR.'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Gagal menyalakan server: ' . $e->getMessage()];
        }
    }

    public static function send(string $targetPhone, string $message, array $options = []): array
    {
        self::ensureSchema();
        $cfg = self::getSettings();
        $serverName = $cfg['server_name'] ?: 'WA Gateway Keuangan BIP';
        $userId = $options['user_id'] ?? (class_exists('Auth') ? Auth::id() : null);
        $batchId = !empty($options['batch_id']) ? (int)$options['batch_id'] : null;
        $itemId = !empty($options['item_id']) ? (int)$options['item_id'] : null;
        $idPembayaran = isset($options['id_pembayaran']) ? (string)$options['id_pembayaran'] : null;

        $formattedTarget = self::formatPhone($targetPhone);
        if ($formattedTarget === '') {
            $err = 'Nomor WhatsApp tujuan tidak valid: ' . $targetPhone;
            self::saveLog($targetPhone, $message, 'failed', ['error' => $err], $userId, $batchId, $itemId, $idPembayaran);
            return ['success' => false, 'message' => $err, 'target' => $targetPhone];
        }

        if (($cfg['enabled'] ?? '1') !== '1') {
            $err = "Server {$serverName} sedang dinonaktifkan di pengaturan WA Gateway Pembayaran Siswa.";
            self::saveLog($formattedTarget, $message, 'failed', ['error' => $err], $userId, $batchId, $itemId, $idPembayaran);
            return ['success' => false, 'message' => $err, 'target' => $formattedTarget];
        }

        $fullMessage = trim($message);
        $includeFooter = $options['include_footer'] ?? true;
        if ($includeFooter && trim((string)($cfg['footer_note'] ?? '')) !== '') {
            $fullMessage .= "\n\n_" . trim((string)$cfg['footer_note']) . "_";
        }

        $provider = strtolower(trim((string)($cfg['provider'] ?? 'self_hosted')));
        $apiUrl = trim((string)($cfg['api_url'] ?? self::LOCAL_SERVER_URL));
        $apiKey = trim((string)($cfg['api_key'] ?? ''));

        $res = self::dispatchHttp($provider, $apiUrl, $apiKey, $formattedTarget, $fullMessage);
        $ok = !empty($res['success']);
        $msg = $ok
            ? "Berhasil dikirim via {$serverName}."
            : "Gagal kirim via {$serverName}: " . ($res['error'] ?? 'Kesalahan gateway.');

        $logId = self::saveLog(
            $formattedTarget,
            $fullMessage,
            $ok ? 'success' : 'failed',
            $res['raw'] ?? ['error' => $res['error'] ?? 'Unknown'],
            $userId,
            $batchId,
            $itemId,
            $idPembayaran
        );

        return [
            'success' => $ok,
            'message' => $msg,
            'target'  => $formattedTarget,
            'log_id'  => $logId,
        ];
    }

    private static function dispatchHttp(string $provider, string $url, string $apiKey, string $target, string $message): array
    {
        $headers = [];
        $payload = [];
        $isJson = false;

        switch ($provider) {
            case 'self_hosted':
                $base = rtrim($url !== '' ? $url : self::LOCAL_SERVER_URL, '/');
                $targetUrl = str_ends_with(strtolower($base), '/api/send') ? $base : ($base . '/api/send');
                $headers = ['Content-Type: application/json'];
                $isJson = true;
                $payload = ['number' => $target, 'message' => $message];
                break;

            case 'wablas':
                $targetUrl = $url !== '' ? $url : 'https://phone.wablas.com/api/send-message';
                $headers = ["Authorization: {$apiKey}"];
                $payload = ['phone' => $target, 'message' => $message];
                break;

            case 'custom':
                $targetUrl = $url !== '' ? $url : self::LOCAL_SERVER_URL . '/api/send';
                $headers = ['Content-Type: application/json'];
                if ($apiKey !== '') {
                    $headers[] = "Authorization: Bearer {$apiKey}";
                }
                $isJson = true;
                $payload = ['number' => $target, 'target' => $target, 'phone' => $target, 'message' => $message];
                break;

            case 'fonnte':
            default:
                $targetUrl = $url !== '' ? $url : 'https://api.fonnte.com/send';
                $headers = ["Authorization: {$apiKey}"];
                $payload = ['target' => $target, 'message' => $message, 'countryCode' => '62'];
                break;
        }

        $postBody = $isJson
            ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)
            : $payload;

        $executeCurl = static function (string $endpoint) use ($headers, $postBody): array {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_POSTFIELDS     => $postBody,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $resp = curl_exec($ch);
            $errNo = curl_errno($ch);
            $errMsg = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            return [$resp, $errNo, $errMsg, $httpCode];
        };

        [$resp, $errNo, $errMsg, $httpCode] = $executeCurl($targetUrl);

        // Jika mode self_hosted diarahkan ke URL proxy/domain lalu mendapat 502/503/504 atau gagal koneksi,
        // otomatis fallback langsung ke server lokal http://127.0.0.1:8002/api/send agar lolos dari Bad Gateway proxy
        $localFallbackUrl = self::LOCAL_SERVER_URL . '/api/send';
        if (
            $provider === 'self_hosted' &&
            strcasecmp($targetUrl, $localFallbackUrl) !== 0 &&
            ($errNo !== 0 || in_array($httpCode, [502, 503, 504], true))
        ) {
            [$fbResp, $fbErrNo, $fbErrMsg, $fbCode] = $executeCurl($localFallbackUrl);
            if ($fbErrNo === 0 && $fbCode >= 200 && $fbCode < 500) {
                $resp = $fbResp;
                $errNo = $fbErrNo;
                $errMsg = $fbErrMsg;
                $httpCode = $fbCode;
            }
        }

        if ($errNo) {
            $friendlyErr = ($errNo === 7 || $errNo === 28)
                ? "Server WA Gateway Keuangan (Port " . self::LOCAL_SERVER_PORT . ") tidak dapat dihubungi ({$errMsg}). Pastikan service wa-server-keuangan berjalan."
                : "cURL Error ({$errNo}): {$errMsg}";
            return ['success' => false, 'error' => $friendlyErr, 'raw' => null];
        }

        $decoded = json_decode((string)$resp, true);
        $ok = ($httpCode >= 200 && $httpCode < 300);
        if ($ok && is_array($decoded)) {
            if (isset($decoded['status'])) {
                $ok = ($decoded['status'] === true || $decoded['status'] === 'true' || $decoded['status'] === 'success');
            } elseif (isset($decoded['success'])) {
                $ok = ($decoded['success'] === true || $decoded['success'] === 'true');
            }
        }

        $errorMsg = null;
        if (!$ok) {
            if (is_array($decoded)) {
                $errorMsg = $decoded['message'] ?? ($decoded['reason'] ?? ("HTTP {$httpCode}"));
            } elseif (in_array($httpCode, [502, 503, 504], true)) {
                $errorMsg = "HTTP {$httpCode} Bad Gateway — Server WA Gateway Keuangan (Port " . self::LOCAL_SERVER_PORT . ") belum aktif / sedang restart. Cek tab WA Gateway Keuangan.";
            } else {
                $plain = trim(strip_tags((string)$resp));
                $errorMsg = $plain !== '' ? mb_substr($plain, 0, 220) : "HTTP {$httpCode}";
            }
        }

        return [
            'success' => $ok,
            'error'   => $errorMsg,
            'raw'     => is_array($decoded) ? $decoded : ['http_code' => $httpCode, 'response' => mb_substr(trim(strip_tags((string)$resp)), 0, 300)],
        ];
    }

    private static function saveLog(
        string $phone,
        string $message,
        string $status,
        mixed $responseData,
        ?int $userId,
        ?int $batchId = null,
        ?int $itemId = null,
        ?string $idPembayaran = null
    ): int {
        try {
            return (int)self::db()->insert('pembayaran_wa_logs', [
                'batch_id'      => $batchId,
                'item_id'       => $itemId,
                'id_pembayaran' => $idPembayaran,
                'phone_number'  => $phone,
                'message'       => $message,
                'status'        => in_array($status, ['success', 'failed', 'pending'], true) ? $status : 'pending',
                'response_data' => is_string($responseData) ? $responseData : json_encode($responseData, JSON_UNESCAPED_UNICODE),
                'sent_by'       => $userId,
            ]);
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function getRecentLogs(int $limit = 30): array
    {
        self::ensureSchema();
        try {
            return self::db()->findAll("
                SELECT l.*, u.full_name AS sender_name
                FROM `pembayaran_wa_logs` l
                LEFT JOIN `users` u ON u.id = l.sent_by
                ORDER BY l.id DESC
                LIMIT {$limit}
            ");
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function clearLogs(): void
    {
        self::ensureSchema();
        try {
            self::db()->query("TRUNCATE TABLE `pembayaran_wa_logs`");
        } catch (Throwable $e) {}
    }
}
