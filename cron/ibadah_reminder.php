<?php
/**
 * CLI Cron Script - Pengingat Push Notification Ibadah Harian (Sholat -10m, Dzikir, Tilawah, Tadabbur)
 *
 * Contoh penggunaan:
 *   php cron/ibadah_reminder.php
 *   php cron/ibadah_reminder.php --force --category=sholat
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/core/Database.php';
require_once BASE_PATH . '/core/WebPushService.php';
require_once BASE_PATH . '/modules/kelola-ibadah-guru/services/IbadahReminderService.php';

$opts = getopt('', ['date::', 'category::', 'force']);

$date = isset($opts['date']) && is_string($opts['date']) ? trim($opts['date']) : null;
$category = isset($opts['category']) && is_string($opts['category']) ? trim($opts['category']) : null;
$force = array_key_exists('force', $opts);

$result = IbadahReminderService::runScheduledDispatch(
    $date !== '' ? $date : null,
    'cli_cron',
    $force,
    $category !== '' ? $category : null
);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
