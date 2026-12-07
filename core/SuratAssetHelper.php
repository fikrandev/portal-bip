<?php
/**
 * SuratAssetHelper - Sumber Terpusat Kop Surat & Footer Gambar Per Unit
 * Portal BIP
 *
 * Mengacu pada Pengaturan Sistem (`settings`):
 * - kop_surat_{UNIT}    : PAUD, SD, SMP, SMA, YAYASAN
 * - footer_surat_{UNIT} : PAUD, SD, SMP, SMA, YAYASAN
 * - nama_sekolah_{UNIT}, kepala_sekolah_{UNIT}, nip_kepala_sekolah_{UNIT}, logo_unit_{UNIT}
 *
 * Seluruh modul persuratan dalam sistem membaca kop & footer melalui helper ini
 * agar konsisten dan cukup diunggah sekali di Pengaturan Sistem.
 */

class SuratAssetHelper
{
    public const UNITS = ['YAYASAN', 'PAUD', 'SD', 'SMP', 'SMA'];

    private static ?array $settingsCache = null;

    public static function clearCache(): void
    {
        self::$settingsCache = null;
    }

    /**
     * Normalisasi string unit / jenjang / nama kelas menjadi salah satu:
     * YAYASAN | PAUD | SD | SMP | SMA
     */
    public static function normalizeUnit(?string $raw, string $default = 'YAYASAN'): string
    {
        $txt = strtoupper(trim((string)$raw));
        if ($txt === '' || $txt === 'SEMUA' || $txt === 'ALL') {
            return in_array($default, self::UNITS, true) ? $default : 'YAYASAN';
        }
        if (in_array($txt, self::UNITS, true)) {
            return $txt;
        }
        if (strpos($txt, 'YAYASAN') !== false || strpos($txt, 'PENGURUS') !== false || strpos($txt, 'BENDAHARA') !== false) {
            return 'YAYASAN';
        }
        if (preg_match('/\b(PAUD|TK|KB|PLAYGROUP|TKA|TKB|RA)\b/i', $txt)) {
            return 'PAUD';
        }
        if (preg_match('/(\b(SMA|SMAIT|MA|XI|XII)\b|\bX[\s\-]|\bKELAS\s*1[0-2](?:\b|[A-Z]))/i', $txt)) {
            return 'SMA';
        }
        if (preg_match('/(\b(SMP|SMPIT|MTS|VII|VIII|IX)\b|\bKELAS\s*[7-9](?:\b|[A-Z]))/i', $txt)) {
            return 'SMP';
        }
        if (preg_match('/(\b(SD|SDIT|MI)\b|\bKELAS\s*[1-6](?:\b|[A-Z]))/i', $txt)) {
            return 'SD';
        }
        return in_array($default, self::UNITS, true) ? $default : 'YAYASAN';
    }

    /**
     * Muat seluruh key pengaturan kop/footer/identitas sekolah sekali per request.
     */
    private static function loadSettings(): array
    {
        if (self::$settingsCache !== null) {
            return self::$settingsCache;
        }

        $map = [];
        try {
            $db = Database::getInstance();
            $rows = $db->findAll("
                SELECT setting_key, setting_value
                FROM `settings`
                WHERE setting_key LIKE 'kop_surat_%'
                   OR setting_key LIKE 'footer_surat_%'
                   OR setting_key LIKE 'kop_unit_%'
                   OR setting_key LIKE 'nama_sekolah_%'
                   OR setting_key LIKE 'kepala_sekolah_%'
                   OR setting_key LIKE 'nip_kepala_sekolah_%'
                   OR setting_key LIKE 'logo_unit_%'
                   OR setting_key IN ('app_name', 'app_logo', 'sk_kop_image', 'sk_footer_image')
            ");
            foreach ($rows as $r) {
                $map[(string)$r['setting_key']] = trim((string)($r['setting_value'] ?? ''));
            }
        } catch (Throwable $e) {
        }

        self::$settingsCache = $map;
        return $map;
    }

    /**
     * Konversi path relatif dari DB menjadi URL publik yang valid.
     */
    public static function toPublicUrl(?string $path): string
    {
        $p = trim((string)$path);
        if ($p === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $p) || str_starts_with($p, 'data:')) {
            return $p;
        }
        $clean = ltrim($p, '/');
        if (str_starts_with($clean, 'uploads/')) {
            $clean = 'public/' . $clean;
        }
        return function_exists('url') ? url($clean) : ('/' . $clean);
    }

    /**
     * Ambil aset Kop Surat, Footer Gambar, Nama Sekolah, dan Kepala Sekolah untuk satu unit.
     *
     * @param string|null $unitRaw           Nama unit / jenjang / unit tugas pegawai
     * @param bool        $fallbackToYayasan Jika unit belum upload kop/footer, fallback ke kop/footer YAYASAN
     */
    public static function getUnitAssets(?string $unitRaw, bool $fallbackToYayasan = true, string $defaultUnit = 'YAYASAN'): array
    {
        $unit = self::normalizeUnit($unitRaw, $defaultUnit);
        $s = self::loadSettings();

        // Kop surat prioritas: kop_surat_{UNIT} -> kop_unit_{UNIT} -> (fallback YAYASAN jika diminta)
        $kopPath = $s["kop_surat_{$unit}"] ?? '';
        if ($kopPath === '' && $unit !== 'YAYASAN') {
            $kopPath = $s["kop_unit_{$unit}"] ?? '';
        }
        if ($kopPath === '' && $fallbackToYayasan && $unit !== 'YAYASAN') {
            $kopPath = $s['kop_surat_YAYASAN'] ?? '';
        }

        // Footer surat prioritas: footer_surat_{UNIT} -> (fallback YAYASAN jika diminta)
        $footerPath = $s["footer_surat_{$unit}"] ?? '';
        if ($footerPath === '' && $fallbackToYayasan && $unit !== 'YAYASAN') {
            $footerPath = $s['footer_surat_YAYASAN'] ?? '';
        }

        $defaultNama = match ($unit) {
            'YAYASAN' => 'YAYASAN BINA INSAN PALU',
            'SD'      => 'SD ISLAM TERPADU BINA INSAN PALU',
            default   => "{$unit} IT BINA INSAN PALU",
        };
        $namaSekolah = ($unit === 'YAYASAN')
            ? ($s['nama_sekolah_YAYASAN'] ?? 'YAYASAN BINA INSAN PALU')
            : (($s["nama_sekolah_{$unit}"] ?? '') ?: $defaultNama);

        $logoUnitPath = ($unit === 'YAYASAN')
            ? ($s['app_logo'] ?? '')
            : (($s["logo_unit_{$unit}"] ?? '') ?: ($s['app_logo'] ?? ''));

        return [
            'unit'            => $unit,
            'kop_path'        => $kopPath,
            'kop_url'         => self::toPublicUrl($kopPath),
            'has_kop'         => $kopPath !== '',
            'footer_path'     => $footerPath,
            'footer_url'      => self::toPublicUrl($footerPath),
            'has_footer'      => $footerPath !== '',
            'nama_sekolah'    => $namaSekolah,
            'kepala_sekolah'  => $s["kepala_sekolah_{$unit}"] ?? '',
            'nip_kepsek'      => $s["nip_kepala_sekolah_{$unit}"] ?? '',
            'logo_unit_url'   => self::toPublicUrl($logoUnitPath),
            'logo_yayasan_url'=> self::toPublicUrl($s['app_logo'] ?? ''),
        ];
    }

    /**
     * Ambil ringkasan aset kop & footer untuk seluruh 5 unit (YAYASAN, PAUD, SD, SMP, SMA).
     */
    public static function getAllUnitsAssets(): array
    {
        $out = [];
        foreach (self::UNITS as $u) {
            $out[$u] = self::getUnitAssets($u, false, $u);
        }
        return $out;
    }

    /**
     * Render blok HTML Kop Surat Gambar jika tersedia pada Pengaturan Sistem.
     * Mengembalikan string kosong bila belum ada gambar kop agar pemanggil dapat memakai fallback teks.
     */
    public static function renderKopImageHtml(?string $unitRaw, array $opts = []): string
    {
        $fallback = $opts['fallback_yayasan'] ?? true;
        $defaultUnit = $opts['default_unit'] ?? 'YAYASAN';
        $assets = self::getUnitAssets($unitRaw, (bool)$fallback, (string)$defaultUnit);
        if (!$assets['has_kop']) {
            return '';
        }
        $marginBottom = $opts['margin_bottom'] ?? '14px';
        $maxHeight = $opts['max_height'] ?? '160px';
        $withBorder = !empty($opts['border_bottom']);
        $borderCss = $withBorder ? 'border-bottom: 2px solid #0f172a; padding-bottom: 6px;' : '';

        return '<div class="bip-kop-img-wrap" style="width:100%;margin-bottom:' . htmlspecialchars($marginBottom) . ';' . $borderCss . '">'
            . '<img src="' . htmlspecialchars($assets['kop_url']) . '" alt="Kop Surat ' . htmlspecialchars($assets['unit']) . '" '
            . 'style="width:100%;height:auto;max-height:' . htmlspecialchars($maxHeight) . ';object-fit:contain;display:block;margin:0 auto;">'
            . '</div>';
    }

    /**
     * Render blok HTML Footer Surat Gambar jika tersedia pada Pengaturan Sistem.
     * Mengembalikan string kosong bila belum ada gambar footer.
     */
    public static function renderFooterImageHtml(?string $unitRaw, array $opts = []): string
    {
        $fallback = $opts['fallback_yayasan'] ?? true;
        $defaultUnit = $opts['default_unit'] ?? 'YAYASAN';
        $assets = self::getUnitAssets($unitRaw, (bool)$fallback, (string)$defaultUnit);
        if (!$assets['has_footer']) {
            return '';
        }
        $marginTop = $opts['margin_top'] ?? '14px';
        $maxHeight = $opts['max_height'] ?? '110px';

        return '<div class="bip-footer-img-wrap" style="width:100%;margin-top:' . htmlspecialchars($marginTop) . ';page-break-inside:avoid;">'
            . '<img src="' . htmlspecialchars($assets['footer_url']) . '" alt="Footer Surat ' . htmlspecialchars($assets['unit']) . '" '
            . 'style="width:100%;height:auto;max-height:' . htmlspecialchars($maxHeight) . ';object-fit:contain;display:block;margin:0 auto;">'
            . '</div>';
    }
}
