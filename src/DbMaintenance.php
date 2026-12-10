<?php
declare(strict_types=1);
/* PROPRIETARY & CONFIDENTIAL — © 2026 Aivrasol Softwares / Flow by Pak. */

namespace App;

final class DbMaintenance
{
    public static function getStats(): array
    {
        $tables = [];
        $totalMb = 0.0;
        $totalFreeMb = 0.0;

        if (Database::isEnabled()) {
            try {
                $pdo = Database::pdo();
                $dbName = Env::get('DB_NAME', '');
                if ($dbName !== '') {
                    $stmt = $pdo->prepare(
                        'SELECT table_name, table_rows,
                                ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb,
                                ROUND(data_free / 1024 / 1024, 2) AS free_mb
                         FROM information_schema.TABLES
                         WHERE table_schema = ?
                         ORDER BY (data_length + index_length) DESC'
                    );
                    $stmt->execute([$dbName]);
                    foreach ($stmt->fetchAll() as $r) {
                        $sz = (float)($r['size_mb'] ?? 0);
                        $fr = (float)($r['free_mb'] ?? 0);
                        $totalMb += $sz;
                        $totalFreeMb += $fr;
                        $tables[] = [
                            'name' => (string)($r['table_name'] ?? ''),
                            'rows' => (int)($r['table_rows'] ?? 0),
                            'sizeMB' => round($sz, 2),
                            'freeUnusedMB' => round($fr, 2),
                        ];
                    }
                }
            } catch (\Throwable $_e) {
            }
        }

        $dataDir = Db::dataDir();
        $countDir = static function (string $sub) use ($dataDir): int {
            $d = $dataDir . DIRECTORY_SEPARATOR . $sub;
            if (!is_dir($d)) {
                return 0;
            }
            $files = @glob($d . DIRECTORY_SEPARATOR . '*.json');
            return is_array($files) ? count($files) : 0;
        };

        $settings = Db::readSettings();
        $maintCfg = array_merge(
            Db::defaultSettings()['dbMaintenance'],
            is_array($settings['dbMaintenance'] ?? null) ? $settings['dbMaintenance'] : []
        );

        return [
            'totalMB' => round($totalMb, 2),
            'totalFreeUnusedMB' => round($totalFreeMb, 2),
            'tables' => $tables,
            'diskCacheFiles' => [
                'meCache' => $countDir('me_cache'),
                'projCache' => $countDir('proj_cache'),
                'resellerExtBypass' => $countDir('reseller_ext_allow'),
            ],
            'config' => $maintCfg,
        ];
    }

    /**
     * 100% safe automated cleanup (keeps all users, resellers, slots, cookies, payments, and project links/titles intact):
     * - Prunes old activity/session/expired-OTP logs older than $keepDays days
     * - Strips heavy inline base64 data:image thumbnails from projects older than $keepDays days (projects & URLs remain 100% intact!)
     * - Removes orphan project vault rows belonging to deleted users
     * - Cleans stale disk cache files older than $keepDays days
     * - Optimizes cleaned tables so MySQL reclaims unused SSD space
     */
    public static function run(int $keepDays = 7, bool $stripOldThumbnails = true, bool $optimizeTables = true): array
    {
        $keepDays = max(1, min(90, $keepDays));
        $now = time();
        $cutTs = $now - ($keepDays * 86400);
        $cutMs = $cutTs * 1000;

        $beforeStats = self::getStats();
        $report = [
            'keepDays' => $keepDays,
            'stripOldThumbnails' => $stripOldThumbnails,
            'ranAt' => Db::isoNow(),
            'beforeMB' => $beforeStats['totalMB'],
            'afterMB' => $beforeStats['totalMB'],
            'reclaimedMB' => 0.0,
            'deletedEvents' => 0,
            'deletedLiveActivity' => 0,
            'deletedSessionsByIp' => 0,
            'deletedExpiredSignups' => 0,
            'deletedOrphanVaults' => 0,
            'strippedThumbnails' => 0,
            'strippedThumbnailBytes' => 0,
            'deletedDiskCacheFiles' => 0,
            'optimizedTables' => [],
        ];

        if (Database::isEnabled()) {
            $pdo = Database::pdo();

            // 1) Prune user_activity_events older than $keepDays (batched to avoid locking)
            try {
                for ($i = 0; $i < 40; $i++) {
                    $stmt = $pdo->prepare('DELETE FROM user_activity_events WHERE created_at < ? LIMIT 5000');
                    $stmt->execute([$cutTs]);
                    $n = $stmt->rowCount();
                    $report['deletedEvents'] += $n;
                    if ($n < 5000) {
                        break;
                    }
                }
            } catch (\Throwable $_e) {
            }

            // 2) Prune live_activity older than $keepDays
            try {
                for ($i = 0; $i < 20; $i++) {
                    $stmt = $pdo->prepare('DELETE FROM live_activity WHERE last_seen_at < ? LIMIT 2000');
                    $stmt->execute([$cutTs]);
                    $n = $stmt->rowCount();
                    $report['deletedLiveActivity'] += $n;
                    if ($n < 2000) {
                        break;
                    }
                }
            } catch (\Throwable $_e) {
            }

            // 3) Prune sessions_by_ip older than 24 hours
            try {
                $cut24hMs = ($now - 86400) * 1000;
                for ($i = 0; $i < 20; $i++) {
                    $stmt = $pdo->prepare('DELETE FROM sessions_by_ip WHERE updated_at_ms < ? LIMIT 2000');
                    $stmt->execute([$cut24hMs]);
                    $n = $stmt->rowCount();
                    $report['deletedSessionsByIp'] += $n;
                    if ($n < 2000) {
                        break;
                    }
                }
            } catch (\Throwable $_e) {
            }

            // 4) Prune expired pending_signups & password_resets
            try {
                $stmt = $pdo->prepare('DELETE FROM pending_signups WHERE expires_at < ?');
                $stmt->execute([$now]);
                $report['deletedExpiredSignups'] += $stmt->rowCount();
            } catch (\Throwable $_e) {
            }
            try {
                $stmt = $pdo->prepare('DELETE FROM password_resets WHERE expires_at < ?');
                $stmt->execute([$now]);
                $report['deletedExpiredSignups'] += $stmt->rowCount();
            } catch (\Throwable $_e) {
            }

            // 5) Delete orphan project vault rows for users that no longer exist in users table
            try {
                $nOrph = $pdo->exec('DELETE v FROM user_project_vault v LEFT JOIN users u ON u.id = v.user_id WHERE u.id IS NULL');
                if (is_int($nOrph)) {
                    $report['deletedOrphanVaults'] = $nOrph;
                }
            } catch (\Throwable $_e) {
            }

            // 6) Strip heavy inline base64 data:image thumbnails from projects older than $keepDays (100% of project links & titles preserved!)
            if ($stripOldThumbnails) {
                try {
                    $lastUid = 0;
                    $updStmt = $pdo->prepare('UPDATE user_project_vault SET projects_json = ? WHERE user_id = ?');
                    while (true) {
                        $sel = $pdo->prepare('SELECT user_id, projects_json FROM user_project_vault WHERE user_id > ? ORDER BY user_id ASC LIMIT 150');
                        $sel->execute([$lastUid]);
                        $rows = $sel->fetchAll();
                        if (empty($rows)) {
                            break;
                        }
                        foreach ($rows as $row) {
                            $uid = (int)($row['user_id'] ?? 0);
                            if ($uid > $lastUid) {
                                $lastUid = $uid;
                            }
                            $rawJson = (string)($row['projects_json'] ?? '');
                            if ($rawJson === '' || stripos($rawJson, 'data:image/') === false) {
                                continue;
                            }
                            $items = json_decode($rawJson, true);
                            if (!is_array($items)) {
                                continue;
                            }
                            $changed = false;
                            foreach ($items as &$p) {
                                if (!is_array($p)) {
                                    continue;
                                }
                                $thumb = (string)($p['thumbnail'] ?? '');
                                if ($thumb === '' || !str_starts_with(strtolower($thumb), 'data:image/')) {
                                    continue;
                                }
                                $pTsMs = max((int)($p['updatedAt'] ?? 0), (int)($p['createdAt'] ?? 0));
                                if ($pTsMs > 0 && $pTsMs < 100000000000) {
                                    $pTsMs *= 1000;
                                }
                                if ($pTsMs === 0 || $pTsMs < $cutMs) {
                                    $report['strippedThumbnailBytes'] += strlen($thumb);
                                    $report['strippedThumbnails']++;
                                    $p['thumbnail'] = '';
                                    $changed = true;
                                }
                            }
                            unset($p);
                            if ($changed) {
                                $enc = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                if (is_string($enc) && $enc !== '') {
                                    $updStmt->execute([$enc, $uid]);
                                }
                            }
                        }
                    }
                } catch (\Throwable $_e) {
                }
            }

            // 7) Optimize cleaned tables to reclaim unused InnoDB SSD space
            if ($optimizeTables) {
                foreach (['user_activity_events', 'live_activity', 'sessions_by_ip', 'user_project_vault'] as $tbl) {
                    try {
                        $pdo->query("OPTIMIZE TABLE `{$tbl}`")->fetchAll();
                        $report['optimizedTables'][] = $tbl;
                    } catch (\Throwable $_e) {
                    }
                }
            }
        }

        // 8) Clean stale disk runtime cache files older than $keepDays (or 48h for ephemeral me_cache/proj_cache)
        $dataDir = Db::dataDir();
        $cacheDirs = [
            'me_cache' => $now - 3600,             // me_cache TTL is 45s; >1h old files are completely stale
            'proj_cache' => $now - (2 * 86400),    // proj_cache TTL is 5m; >2d old files are stale
            'reseller_ext_allow' => $now - (2 * 86400),
        ];
        foreach ($cacheDirs as $sub => $cutoff) {
            $d = $dataDir . DIRECTORY_SEPARATOR . $sub;
            if (!is_dir($d)) {
                continue;
            }
            $files = @glob($d . DIRECTORY_SEPARATOR . '*.json');
            if (!is_array($files)) {
                continue;
            }
            foreach ($files as $f) {
                $mt = @filemtime($f) ?: 0;
                if ($mt > 0 && $mt < $cutoff) {
                    if (@unlink($f)) {
                        $report['deletedDiskCacheFiles']++;
                    }
                }
            }
        }

        $afterStats = self::getStats();
        $report['afterMB'] = $afterStats['totalMB'];
        $report['reclaimedMB'] = round(max(0.0, $report['beforeMB'] - $report['afterMB']), 2);
        $report['strippedThumbnailMB'] = round($report['strippedThumbnailBytes'] / 1024 / 1024, 2);

        // Persist last run report into settings
        try {
            $settings = Db::readSettings();
            $curMaint = array_merge(
                Db::defaultSettings()['dbMaintenance'],
                is_array($settings['dbMaintenance'] ?? null) ? $settings['dbMaintenance'] : []
            );
            $curMaint['autoCleanupDays'] = $keepDays;
            $curMaint['stripOldThumbnails'] = $stripOldThumbnails;
            $curMaint['lastRunAt'] = $report['ranAt'];
            $curMaint['lastReport'] = $report;
            $settings['dbMaintenance'] = $curMaint;
            Db::writeSettings($settings);
        } catch (\Throwable $_e) {
        }

        return $report;
    }
}
