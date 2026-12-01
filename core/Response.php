<?php
/**
 * Portal BIP - Response Helper
 * 
 * Utility methods for HTTP responses, redirects, and flash messages.
 */

class Response
{
    /**
     * Send a JSON response
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redirect to a URL (optionally with flash message)
     */
    public static function redirect(string $url, ?string $message = null, string $type = 'success'): void
    {
        if ($message !== null) {
            $_SESSION['flash_' . $type] = $message;
        }
        header('Location: ' . $url);
        exit;
    }

    /**
     * Redirect back to the previous page
     */
    public static function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard';
        header('Location: ' . $referer);
        exit;
    }

    /**
     * Redirect with a success flash message
     */
    public static function withSuccess(string $url, string $message): void
    {
        $_SESSION['flash_success'] = $message;
        self::redirect($url);
    }

    /**
     * Redirect with an error flash message
     */
    public static function withError(string $url, string $message): void
    {
        $_SESSION['flash_error'] = $message;
        self::redirect($url);
    }

    /**
     * Redirect with a warning flash message
     */
    public static function withWarning(string $url, string $message): void
    {
        $_SESSION['flash_warning'] = $message;
        self::redirect($url);
    }

    /**
     * Redirect back with validation errors and old input
     */
    public static function backWithErrors(array $errors, array $oldInput = []): void
    {
        $_SESSION['validation_errors'] = $errors;
        $_SESSION['old_input'] = $oldInput;
        self::back();
    }

    /**
     * Get and clear flash message
     */
    public static function flash(string $type): ?string
    {
        $key = 'flash_' . $type;
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $message;
    }

    /**
     * Get and clear validation errors
     */
    public static function validationErrors(): array
    {
        $errors = $_SESSION['validation_errors'] ?? [];
        unset($_SESSION['validation_errors']);
        return $errors;
    }

    /**
     * Get and clear old input
     */
    public static function oldInput(string $field, mixed $default = ''): string
    {
        $value = $_SESSION['old_input'][$field] ?? ($default ?? '');
        if (isset($_SESSION['old_input'][$field])) {
            // Don't unset individual fields; clear all at once
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Clear all old input
     */
    public static function clearOldInput(): void
    {
        unset($_SESSION['old_input']);
    }

    /**
     * Render custom Access Denied (403) error page without letting Nginx intercept the response.
     * For non-PJAX JSON/API requests, returns JSON with HTTP 403; for browser HTML/PJAX requests,
     * sends HTTP 200 with noindex/no-store headers so reverse proxies / Nginx never override it.
     */
    public static function forbidden(
        string $message = 'Anda tidak memiliki akses ke halaman ini.',
        ?string $backUrl = null,
        ?string $backLabel = null
    ): void {
        $isPjax = !empty($_SERVER['HTTP_X_PORTAL_PJAX']);
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        $xRequestedWith = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

        $isAjaxJson = !$isPjax && (
            ($xRequestedWith === 'xmlhttprequest' && strpos($accept, 'text/html') === false)
            || (strpos($accept, 'application/json') !== false && strpos($accept, 'text/html') === false)
            || strpos($contentType, 'application/json') !== false
        );

        if ($isAjaxJson) {
            self::json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if (!headers_sent()) {
            // Gunakan status 200 untuk halaman HTML custom agar Nginx (fastcgi/proxy_intercept_errors)
            // tidak menimpa tampilan dengan halaman default "403 Forbidden nginx"
            http_response_code(200);
            header('Content-Type: text/html; charset=utf-8');
            header('X-Robots-Tag: noindex, nofollow');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }

        $errorMessage = $message;
        $dashboardUrl = $backUrl ?: (function_exists('url') ? url('dashboard') : '/dashboard');
        $dashboardLabel = $backLabel ?: 'Kembali ke Dashboard';

        include TEMPLATES_PATH . '/errors/403.php';
        exit;
    }
}

/**
 * Flash Notification Helper (Alias for Response Flash Messages)
 */
class Flash
{
    public static function success(string $message): void
    {
        $_SESSION['flash_success'] = $message;
    }

    public static function error(string $message): void
    {
        $_SESSION['flash_error'] = $message;
    }

    public static function info(string $message): void
    {
        $_SESSION['flash_info'] = $message;
    }

    public static function warning(string $message): void
    {
        $_SESSION['flash_warning'] = $message;
    }
}
