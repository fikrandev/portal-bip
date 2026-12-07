<?php
/**
 * SecurityHelper & Performance Stamp Cache - Portal BIP
 *
 * Menyediakan:
 * 1. Validasi file upload ketat berbasis MIME asli (finfo + getimagesize + anti-polyglot PHP/script).
 * 2. Proteksi Open Redirect untuk URL tujuan login & referer.
 * 3. Schema Stamp Cache ringan (<0.05ms is_file check) untuk mengeliminasi DDL berulang per request.
 * 4. Shared File Cache ringan untuk global settings & data referensi lintas session.
 */

class SecurityHelper
{
    /**
     * Peta whitelist ekstensi -> MIME types yang diizinkan
     */
    private const MIME_MAP = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png', 'image/x-png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'ico'  => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'],
        'svg'  => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
        'pdf'  => ['application/pdf'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream', 'application/cdfv2'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    ];

    /**
     * Validasi file upload secara ketat:
     * - Cek is_uploaded_file & kode error
     * - Cek ukuran maksimal
     * - Cek ekstensi whitelist & tolak double-extension berbahaya (.php.jpg)
     * - Cek MIME asli menggunakan finfo
     * - Cek getimagesize() untuk gambar raster
     * - Cek anti-polyglot (tolak tag <?php / <script berbahaya di dalam file gambar/SVG)
     *
     * @return array{ok: bool, ext?: string, mime?: string, message?: string}
     */
    public static function validateUploadedFile(
        array $file,
        array $allowedExts,
        int $maxBytes = 5242880,
        bool $requireUploadedCheck = true
    ): array {
        if (empty($file) || !isset($file['tmp_name'], $file['error'])) {
            return ['ok' => false, 'message' => 'File tidak valid atau belum dipilih.'];
        }
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Upload gagal (kode error: ' . (int)$file['error'] . ').'];
        }

        $tmp = (string)$file['tmp_name'];
        if ($tmp === '' || !is_file($tmp)) {
            return ['ok' => false, 'message' => 'File sementara tidak ditemukan.'];
        }
        if ($requireUploadedCheck && !is_uploaded_file($tmp)) {
            return ['ok' => false, 'message' => 'Sumber file upload tidak sah.'];
        }

        $size = (int)($file['size'] ?? filesize($tmp));
        if ($size <= 0) {
            return ['ok' => false, 'message' => 'File kosong tidak diizinkan.'];
        }
        if ($size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'message' => "Ukuran file melebihi batas maksimal {$maxMb} MB."];
        }

        $origName = basename((string)($file['name'] ?? ''));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedClean = array_map('strtolower', $allowedExts);

        if ($ext === '' || !in_array($ext, $allowedClean, true)) {
            return ['ok' => false, 'message' => 'Format file tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $allowedClean)) . '.'];
        }

        // Tolak nama file yang mengandung ekstensi skrip server berbahaya (misal shell.php.jpg)
        if (preg_match('/\.(php\d?|phtml|phar|shtml|cgi|pl|py|sh|exe|bat|cmd|jsp|asp|aspx)(\.|$)/i', $origName)) {
            return ['ok' => false, 'message' => 'Nama file mengandung pola ekstensi berbahaya dan ditolak sistem.'];
        }

        // Deteksi MIME asli isi file menggunakan finfo
        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $detectedMime = strtolower((string)@finfo_file($fi, $tmp));
            }
        }

        // Blokir MIME skrip PHP / executable apa pun ekstensinya
        if ($detectedMime !== '' && preg_match('#(x-php|text/x-php|application/x-httpd-php|x-executable|x-dosexec|x-shellscript)#i', $detectedMime)) {
            return ['ok' => false, 'message' => 'Isi file terdeteksi sebagai skrip berbahaya dan ditolak.'];
        }

        if ($detectedMime !== '' && isset(self::MIME_MAP[$ext])) {
            if (!in_array($detectedMime, self::MIME_MAP[$ext], true)) {
                return ['ok' => false, 'message' => 'Isi file tidak cocok dengan format .' . strtoupper($ext) . ' yang diizinkan.'];
            }
        }

        // Verifikasi struktur gambar raster
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $imgInfo = @getimagesize($tmp);
            if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
                return ['ok' => false, 'message' => 'File gambar rusak atau bukan gambar yang valid.'];
            }
        }

        // Cek anti-polyglot pada header & isi file gambar/SVG
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico', 'svg'], true)) {
            $head = (string)@file_get_contents($tmp, false, null, 0, $ext === 'svg' ? 262144 : 8192);
            if (preg_match('/<\?(php|=)/i', $head)) {
                return ['ok' => false, 'message' => 'File mengandung kode berbahaya (PHP tag) dan ditolak.'];
            }
            if ($ext === 'svg' && preg_match('/(<script\b|javascript:|on[a-z]+\s*=|<foreignObject\b)/i', $head)) {
                return ['ok' => false, 'message' => 'File SVG mengandung skrip berbahaya dan ditolak.'];
            }
        }

        return [
            'ok'   => true,
            'ext'  => $ext,
            'mime' => $detectedMime,
        ];
    }

    /**
     * Validasi URL redirect agar hanya mengarah ke domain sendiri / path relatif aman (anti Open Redirect)
     */
    public static function safeRedirectUrl(?string $targetUrl, string $fallbackUrl): string
    {
        $url = trim((string)$targetUrl);
        if ($url === '') {
            return $fallbackUrl;
        }
        // Tolak CRLF injection (Header Splitting)
        if (preg_match('/[\r\n]/', $url)) {
            return $fallbackUrl;
        }
        // Path relatif lokal (dimulai '/' tapi bukan '//') selalu aman
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        // Jika URL absolut, pastikan skema http/https dan host sama persis dengan server / BASE_URL
        $parsed = @parse_url($url);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return $fallbackUrl;
        }
        $scheme = strtolower((string)($parsed['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $fallbackUrl;
        }

        $allowedHosts = [];
        if (!empty($_SERVER['HTTP_HOST'])) {
            $allowedHosts[] = strtolower(preg_replace('/:\d+$/', '', (string)$_SERVER['HTTP_HOST']));
        }
        if (defined('BASE_URL')) {
            $baseHost = @parse_url(BASE_URL, PHP_URL_HOST);
            if ($baseHost) {
                $allowedHosts[] = strtolower((string)$baseHost);
            }
        }
        $targetHost = strtolower((string)$parsed['host']);
        if (!in_array($targetHost, $allowedHosts, true)) {
            return $fallbackUrl;
        }
        return $url;
    }

    /**
     * Schema Stamp Cache: cek cepat (<0.05ms) apakah schema suatu modul versi $version sudah diinisialisasi.
     */
    public static function hasSchemaStamp(string $name, string $version = 'v1'): bool
    {
        $path = self::schemaStampPath($name, $version);
        return is_file($path);
    }

    public static function markSchemaStamp(string $name, string $version = 'v1'): void
    {
        $path = self::schemaStampPath($name, $version);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($path, date('c'), LOCK_EX);
        }
    }

    private static function schemaStampPath(string $name, string $version): string
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
        $safeVer  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $version);
        $dbKey    = defined('DB_NAME') ? substr(md5((string)DB_NAME), 0, 8) : 'db';
        return BASE_PATH . "/storage/logs/.schema_{$safeName}_{$safeVer}_{$dbKey}.stamp";
    }

    /**
     * Shared file cache ringan (JSON) untuk data baca global seperti system settings & tahun akademik
     */
    public static function cacheGet(string $key, int $ttlSeconds = 300): mixed
    {
        $file = self::cacheFilePath($key);
        if (!is_file($file)) {
            return null;
        }
        $mtime = @filemtime($file);
        if ($mtime === false || (time() - $mtime) >= $ttlSeconds) {
            return null;
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }
        $decoded = @json_decode($raw, true);
        return is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : null;
    }

    public static function cacheSet(string $key, mixed $data): void
    {
        $file = self::cacheFilePath($key);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $payload = json_encode(['ts' => time(), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($payload !== false) {
                @file_put_contents($file, $payload, LOCK_EX);
            }
        }
    }

    public static function cacheForget(string $key): void
    {
        $file = self::cacheFilePath($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function cacheFilePath(string $key): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $dbKey = defined('DB_NAME') ? substr(md5((string)DB_NAME), 0, 8) : 'db';
        return BASE_PATH . "/storage/cache/{$safe}_{$dbKey}.json";
    }
}
