<?php
declare(strict_types=1);

// Automated 7-Day Safe DB & Cache Cleanup Cron Script
// Recommended Cron (daily at 3:15 AM): 15 3 * * * /usr/bin/php /home/flowbypak/htdocs/flowbypak.com/cron_db_cleanup.php >> /home/flowbypak/logs/db_cleanup.log 2>&1
require_once __DIR__ . '/src/Env.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Db.php';
require_once __DIR__ . '/src/DbMaintenance.php';

App\Env::load(__DIR__);

$settings = App\Db::readSettings();
$cfg = is_array($settings['dbMaintenance'] ?? null) ? $settings['dbMaintenance'] : [];
$days = isset($argv[1]) && is_numeric($argv[1]) ? (int)$argv[1] : (int)($cfg['autoCleanupDays'] ?? 7);
$stripThumbs = array_key_exists('stripOldThumbnails', $cfg) ? (bool)$cfg['stripOldThumbnails'] : true;

$report = App\DbMaintenance::run($days, $stripThumbs, true);
echo '[' . date('Y-m-d H:i:s') . '] ' . json_encode($report, JSON_UNESCAPED_SLASHES) . PHP_EOL;
