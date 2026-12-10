<?php
declare(strict_types=1);

namespace App\Routes;

use App\Db;
use App\Env;
use App\ExpiryNotifier;
use App\Helpers;
use App\Http;
use App\Mailer;

final class AdminRoutes
{
    public static function dispatch(string $method, string $path): bool
    {
        if ($method === 'GET' && $path === '/admin/verify') {
            $admin = Helpers::requireAdmin();
            Http::json(['success' => true, 'authenticated' => true, 'ok' => true, 'admin' => $admin]);
        }
        if ($method === 'GET' && $path === '/admin/stats') {
            Helpers::requireAdmin();
            self::adminStats();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/reports/overview') {
            Helpers::requireAdmin();
            self::adminReportsOverview();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/suspend-user') {
            Helpers::requireAdmin();
            self::adminReportsSuspendUser();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/suspend-ip') {
            Helpers::requireAdmin();
            self::adminReportsSuspendIp();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/force-logout') {
            Helpers::requireAdmin();
            self::adminReportsForceLogout();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/force-logout-all') {
            Helpers::requireAdmin();
            self::adminReportsForceLogoutAll();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/clear-logout-cooldown') {
            Helpers::requireAdmin();
            self::adminReportsClearLogoutCooldown();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/user-cooldown') {
            Helpers::requireAdmin();
            self::adminReportsUserCooldown();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/reports/bulk-suspend') {
            Helpers::requireAdmin();
            self::adminReportsBulkSuspend();
            return true;
        }
        if ($method === 'GET' && preg_match('#^/admin/reports/user-inspector/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminReportsUserInspector((int)$m[1]);
            return true;
        }
        if ($method === 'GET' && $path === '/admin/users') {
            Helpers::requireAdmin();
            self::adminUsersList();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/users') {
            Helpers::requireAdmin();
            self::adminCreateUser();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/users/reset-limit-by-email') {
            Helpers::requireAdmin();
            self::adminResetLimitByEmail();
            return true;
        }
        if ($method === 'PUT' && preg_match('#^/admin/users/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminUpdateUser((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/reset-device-lock$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminResetDeviceLock((int)$m[1]);
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/admin/users/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminDeleteUser((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/reset-limit$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminResetLimit((int)$m[1]);
            return true;
        }
        if ($method === 'GET' && $path === '/admin/pending-approvals') {
            Helpers::requireAdmin();
            $pending = [];
            if (\App\Database::isEnabled()) {
                $rows = \App\Database::pdo()->query("SELECT * FROM users WHERE status IN ('pending', 'pending_approval') ORDER BY id DESC")->fetchAll();
                foreach ($rows as $row) {
                    $extra = !empty($row['extra_json']) ? json_decode((string)$row['extra_json'], true) : [];
                    if (!is_array($extra)) $extra = [];
                    $plan = (string)($row['plan'] ?? 'pro');
                    $pending[] = [
                        'id' => (int)$row['id'],
                        'name' => (string)($row['name'] ?? ''),
                        'username' => (string)($row['username'] ?? ''),
                        'email' => (string)($row['email'] ?? ''),
                        'plainPasswordHint' => $row['plain_password_hint'] ?? null,
                        'plan' => $plan,
                        'requestedDays' => (int)($extra['requestedDays'] ?? $row['days_remaining'] ?? Helpers::getPlanDurationDays($plan)),
                        'resellerId' => $row['reseller_id'] !== null ? (int)$row['reseller_id'] : null,
                        'resellerName' => $extra['resellerName'] ?? null,
                        'resellerEmail' => $extra['resellerEmail'] ?? null,
                        'createdAt' => $row['created_at'] ?? null,
                        'status' => (string)($row['status'] ?? 'pending'),
                    ];
                }
                Http::json(['success' => true, 'pending' => $pending, 'total' => count($pending)]);
            }
            $users = Db::readUsers();
            foreach ($users as $u) {
                $st = $u['status'] ?? '';
                if ($st === 'pending' || $st === 'pending_approval') {
                    $pending[] = [
                        'id' => $u['id'],
                        'name' => $u['name'] ?? '',
                        'username' => $u['username'] ?? '',
                        'email' => $u['email'] ?? '',
                        'plainPasswordHint' => $u['plainPasswordHint'] ?? null,
                        'plan' => $u['plan'] ?? 'pro',
                        'requestedDays' => (int)($u['requestedDays'] ?? $u['daysRemaining'] ?? Helpers::getPlanDurationDays((string)($u['plan'] ?? 'pro'))),
                        'resellerId' => $u['resellerId'] ?? null,
                        'resellerName' => $u['resellerName'] ?? null,
                        'resellerEmail' => $u['resellerEmail'] ?? null,
                        'createdAt' => $u['createdAt'] ?? null,
                        'status' => $st,
                    ];
                }
            }
            Http::json(['success' => true, 'pending' => $pending, 'total' => count($pending)]);
        }
        if ($method === 'PUT' && preg_match('#^/admin/users/(\d+)/approve$#', $path, $m)) {
            Helpers::requireAdmin();
            $userId = (int)$m[1];
            if (\App\Database::isEnabled()) {
                $u = Db::findUserByIdMysql($userId);
                if (!$u) {
                    Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
                }
                $days = (int)($u['requestedDays'] ?? $u['daysRemaining'] ?? Helpers::getPlanDurationDays((string)($u['plan'] ?? 'pro')));
                $u['status'] = 'active';
                $u['planExpiresAt'] = Db::isoNow($days * 86400);
                $u['daysRemaining'] = $days;
                $u['approvedAt'] = Db::isoNow();
                $u['updatedAt'] = Db::isoNow();
                Db::upsertSingleUser($u);
                $safe = $u;
                unset($safe['passwordHash']);
                $planUpper = strtoupper((string)($safe['plan'] ?? 'pro'));
                Http::json([
                    'success' => true,
                    'message' => "User {$safe['email']} ($planUpper) has been APPROVED and is now ACTIVE for $days days!",
                    'user' => $safe,
                ]);
            }
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    $days = (int)($u['requestedDays'] ?? $u['daysRemaining'] ?? Helpers::getPlanDurationDays((string)($u['plan'] ?? 'pro')));
                    $users[$i]['status'] = 'active';
                    $users[$i]['planExpiresAt'] = Db::isoNow($days * 86400);
                    $users[$i]['daysRemaining'] = $days;
                    $users[$i]['approvedAt'] = Db::isoNow();
                    Db::writeUsers($users, ['immediate' => true]);
                    $safe = $users[$i];
                    unset($safe['passwordHash']);
                    $planUpper = strtoupper((string)($safe['plan'] ?? 'pro'));
                    Http::json([
                        'success' => true,
                        'message' => "User {$safe['email']} ($planUpper) has been APPROVED and is now ACTIVE for $days days!",
                        'user' => $safe,
                    ]);
                }
            }
            Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
        }
        if ($method === 'PUT' && preg_match('#^/admin/users/(\d+)/reject$#', $path, $m)) {
            Helpers::requireAdmin();
            $userId = (int)$m[1];
            if (\App\Database::isEnabled()) {
                $u = Db::findUserByIdMysql($userId);
                if (!$u) {
                    Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
                }
                if (!empty($u['resellerId'])) {
                    \App\Database::pdo()->prepare('UPDATE resellers SET users_created = GREATEST(0, COALESCE(users_created, 0) - 1) WHERE id = ?')
                        ->execute([(int)$u['resellerId']]);
                }
                Db::markUserDeleted($u['id'], (string)($u['email'] ?? ''));
                Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                Db::deleteSingleUserMysql($userId);
                Db::clearCaches();
                Http::json(['success' => true, 'message' => "User registration request for {$u['email']} has been rejected."]);
            }
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    if (!empty($u['resellerId'])) {
                        $resellers = Db::readResellers();
                        foreach ($resellers as $ri => $r) {
                            if (($r['id'] ?? null) === $u['resellerId'] && ((int)($r['usersCreated'] ?? 0)) > 0) {
                                $resellers[$ri]['usersCreated'] = max(0, (int)$r['usersCreated'] - 1);
                                Db::writeResellers($resellers);
                                break;
                            }
                        }
                    }
                    Db::markUserDeleted($u['id'], (string)($u['email'] ?? ''));
                    Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                    array_splice($users, $i, 1);
                    Db::writeUsers($users, ['immediate' => true]);
                    Http::json(['success' => true, 'message' => "User registration request for {$u['email']} has been rejected."]);
                }
            }
            Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
        }

        // Settings & Public Settings
        if ($method === 'GET' && $path === '/settings/public') {
            self::publicSettings();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/settings') {
            Helpers::requireAdmin();
            $s = Db::readSettings();
            $eff = self::resolveEffectiveAppConfigs($s);
            $s['desktopApp'] = $eff['desktopApp'];
            $s['mobileApp'] = $eff['mobileApp'];
            Http::json(['success' => true, 'settings' => $s]);
        }
        if ($method === 'GET' && $path === '/admin/settings/tools-visibility') {
            Helpers::requireAdmin();
            $settings = Db::readSettings();
            $defaults = Db::defaultSettings()['toolsVisibility'];
            Http::json(['success' => true, 'toolsVisibility' => array_merge($defaults, $settings['toolsVisibility'] ?? [])]);
        }
        if ($method === 'PUT' && $path === '/admin/settings/tools-visibility') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $defaults = Db::defaultSettings()['toolsVisibility'];
            $settings['toolsVisibility'] = array_merge(
                $defaults,
                $settings['toolsVisibility'] ?? [],
                is_array($body['toolsVisibility'] ?? null) ? $body['toolsVisibility'] : []
            );
            Db::writeSettings($settings);
            Http::json(['success' => true, 'message' => 'Tools visibility settings saved successfully', 'toolsVisibility' => $settings['toolsVisibility']]);
        }
        if ($method === 'PUT' && $path === '/admin/settings') {
            Helpers::requireAdmin();
            $current = Db::readSettings();
            $update = Http::body();
            $sanitized = $update;
            if (is_array($sanitized['surfsharkCodes'] ?? null)) {
                $sanitized['surfsharkCodes'] = array_values(array_filter($sanitized['surfsharkCodes'], function ($item) {
                    $p = strtolower((string)($item['plan'] ?? 'basic'));
                    return !in_array($p, ['basic', 'free', 'trial', 'vibe', 'starter'], true);
                }));
            }
            $merged = array_merge($current, $sanitized);
            foreach (['windowsApp', 'broadcast', 'plans', 'planDurations', 'demoConfig', 'mobileApp', 'desktopApp', 'maintenance', 'toolsVisibility', 'extensions'] as $k) {
                if (is_array($current[$k] ?? null) || is_array($update[$k] ?? null)) {
                    $merged[$k] = array_merge($current[$k] ?? [], is_array($update[$k] ?? null) ? $update[$k] : []);
                }
            }
            if (is_array($merged['demoConfig'] ?? null)) {
                $dc = Helpers::getDemoConfig($merged);
                $merged['demoConfig'] = [
                    'enabled' => $dc['enabled'],
                    'durationValue' => $dc['durationValue'],
                    'durationUnit' => $dc['durationUnit'],
                    'credits' => $dc['credits'],
                    'assignedSlot' => $dc['assignedSlot'],
                    'assignedSlots' => $dc['assignedSlots'],
                    'includeResellerDemos' => $dc['includeResellerDemos'],
                    'onePerIp' => $dc['onePerIp'],
                    'onePerDevice' => $dc['onePerDevice'],
                ];
                if (!is_array($merged['plans']['demo'] ?? null)) {
                    $merged['plans']['demo'] = ['name' => 'Demo', 'price' => 0, 'credits' => $dc['credits'], 'days' => 0, 'visible' => $dc['enabled'], 'description' => 'Timed free demo account'];
                }
                $merged['plans']['demo']['credits'] = $dc['credits'];
                $merged['plans']['demo']['demoHours'] = $dc['durationUnit'] === 'days' ? ($dc['durationValue'] * 24) : $dc['durationValue'];
                $merged['plans']['demo']['days'] = $dc['durationUnit'] === 'days' ? (int)$dc['durationValue'] : 0;
                $merged['plans']['demo']['visible'] = $dc['enabled'];
                if (is_array($merged['resellerPlanCredits'] ?? null)) {
                    $merged['resellerPlanCredits']['demo'] = $dc['credits'];
                }
            }
            if (is_array($current['extensions']['flow'] ?? null) && is_array($update['extensions']['flow'] ?? null)) {
                $merged['extensions']['flow'] = array_merge($current['extensions']['flow'], $update['extensions']['flow']);
            }
            // Ensure enabled Mobile App / Desktop App always have a valid downloadUrl when local files exist
            if (is_array($merged['mobileApp'] ?? null)) {
                $mUrl = trim((string)($merged['mobileApp']['downloadUrl'] ?? ''));
                if (!empty($merged['mobileApp']['enabled']) && $mUrl === '') {
                    $mobDirChk = Db::dataDir() . DIRECTORY_SEPARATOR . 'mobile_app';
                    if (is_dir($mobDirChk) && !empty(glob($mobDirChk . DIRECTORY_SEPARATOR . '*.apk'))) {
                        $merged['mobileApp']['downloadUrl'] = '/downloads/mobile-app';
                    }
                }
            }
            if (is_array($merged['desktopApp'] ?? null)) {
                $dUrl = trim((string)($merged['desktopApp']['downloadUrl'] ?? ''));
                if (!empty($merged['desktopApp']['enabled']) && $dUrl === '') {
                    $deskDirChk = Db::dataDir() . DIRECTORY_SEPARATOR . 'desktop_app';
                    $hasDeskFile = is_dir($deskDirChk) && !empty(array_merge(
                        glob($deskDirChk . DIRECTORY_SEPARATOR . '*.exe') ?: [],
                        glob($deskDirChk . DIRECTORY_SEPARATOR . '*.dmg') ?: [],
                        glob($deskDirChk . DIRECTORY_SEPARATOR . '*.zip') ?: []
                    ));
                    if ($hasDeskFile) {
                        $merged['desktopApp']['downloadUrl'] = '/downloads/desktop';
                    }
                }
            }
            $merged['allowTrialExtensionAccess'] = array_key_exists('allowTrialExtensionAccess', $update)
                ? (bool)$update['allowTrialExtensionAccess']
                : (($current['allowTrialExtensionAccess'] ?? true) !== false);
            Db::writeSettings($merged);
            Http::json(['success' => true, 'message' => 'Settings saved successfully', 'settings' => $merged]);
        }
        if ($method === 'PUT' && $path === '/admin/settings/trial-extension-access') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $settings['allowTrialExtensionAccess'] = !empty($body['allowTrialExtensionAccess']);
            Db::writeSettings($settings);
            Http::json([
                'success' => true,
                'message' => $settings['allowTrialExtensionAccess']
                    ? 'Free Trial Extension Access ENABLED! Free trial users can now download and use the extension.'
                    : 'Free Trial Extension Access DISABLED! Free trial users will be prompted to upgrade.',
                'allowTrialExtensionAccess' => $settings['allowTrialExtensionAccess'],
            ]);
        }
        if ($method === 'POST' && $path === '/admin/maintenance') {
            Helpers::requireAdmin();
            $body = Http::body();
            $current = Db::readSettings();
            $m = $current['maintenance'] ?? [];
            $updated = [
                'enabled' => array_key_exists('enabled', $body) ? (bool)$body['enabled'] : !empty($m['enabled']),
                'title' => array_key_exists('title', $body) ? (string)$body['title'] : ($m['title'] ?? 'Scheduled System Maintenance'),
                'message' => array_key_exists('message', $body) ? (string)$body['message'] : ($m['message'] ?? 'Pak Flow is currently undergoing scheduled platform upgrades to bring you enhanced performance and faster AI rendering. We will be back online shortly.'),
                'customUrl' => array_key_exists('customUrl', $body) ? (string)$body['customUrl'] : ($m['customUrl'] ?? ''),
                'customUrlTitle' => array_key_exists('customUrlTitle', $body) ? (string)$body['customUrlTitle'] : ($m['customUrlTitle'] ?? 'Join WhatsApp Channel for Updates'),
                'redirectToCustomUrl' => array_key_exists('redirectToCustomUrl', $body) ? (bool)$body['redirectToCustomUrl'] : !empty($m['redirectToCustomUrl']),
                'updatedAt' => Db::isoNow(),
            ];
            $current['maintenance'] = $updated;
            Db::writeSettings($current);
            Http::json([
                'success' => true,
                'message' => $updated['enabled'] ? 'Maintenance Mode is now ACTIVE on the website' : 'Maintenance Mode has been DISABLED',
                'maintenance' => $updated,
            ]);
        }
        if ($method === 'POST' && $path === '/admin/broadcast') {
            Helpers::requireAdmin();
            self::adminBroadcast();
        }
        if ($method === 'POST' && $path === '/admin/send-email') {
            Helpers::requireAdmin();
            self::adminSendEmail();
            return true;
        }
        if (($method === 'GET' || $method === 'POST') && $path === '/admin/run-expiry-emails') {
            Helpers::requireAdmin();
            $res = ExpiryNotifier::run(true, 500);
            Http::json(['success' => true, 'result' => $res]);
        }

        // App & Extension Uploads / Downloads
        if ($method === 'POST' && $path === '/admin/upload-app') {
            Helpers::requireAdmin();
            self::uploadApp();
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/app/download', '/download/app', '/download-app'], true)) {
            self::downloadApp();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/extensions') {
            Helpers::requireAdmin();
            $settings = Db::readSettings();
            Http::json(['success' => true, 'extensions' => $settings['extensions'] ?? Db::defaultSettings()['extensions']]);
        }
        if ($method === 'GET' && $path === '/admin/controls/config') {
            Helpers::requireAdmin();
            self::adminGetControlsConfig();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/extension/regenerate') {
            Helpers::requireAdmin();
            self::regenerateExtensionZip();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/extension/version-range') {
            Helpers::requireAdmin();
            self::adminUpdateExtVersionRange();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/extension/build-webstore') {
            Helpers::requireAdmin();
            self::buildWebStoreExtensionZip();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/mobile-app/upload') {
            Helpers::requireAdmin();
            self::uploadMobileAppApk();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/desktop-app/upload') {
            Helpers::requireAdmin();
            self::uploadDesktopAppFile();
            return true;
        }
        if ($method === 'GET' && $path === '/desktop/config') {
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $settings = Db::readSettings();
            $eff = self::resolveEffectiveAppConfigs($settings);
            $dApp = $eff['desktopApp'];
            // Never expose raw proxy credentials or GitHub repository URLs on public config
            unset($dApp['proxies']);
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'flowbypak.com')) ?: 'flowbypak.com';
            if (!empty($dApp['enabled']) || !empty($dApp['downloadUrl'])) {
                $dApp['downloadUrl'] = '/downloads/desktop';
                $dApp['updateFeedUrl'] = $proto . '://' . $host . '/downloads/desktop/';
            }
            $respArr = [
                'success' => true,
                'desktopApp' => $dApp,
            ];
            $dCacheFile = Db::dataDir() . DIRECTORY_SEPARATOR . 'desktop_config_cache.json';
            $dEncoded = json_encode($respArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($dEncoded) && $dEncoded !== '') {
                $dTmp = $dCacheFile . '.tmp.' . getmypid();
                if (@file_put_contents($dTmp, $dEncoded) !== false) {
                    if (!@rename($dTmp, $dCacheFile)) {
                        @unlink($dTmp);
                    }
                }
            }
            Http::json($respArr);
        }
        if ($method === 'GET' && $path === '/desktop/proxies') {
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $access = Helpers::resolveSlotRequestAccess(true, true);
            if (!empty($access['forcedLogout'])) {
                Http::json($access['forcedLogout'], 401);
            }
            if (!empty($access['flowLocked']) || empty($access['user'])) {
                Http::json(['success' => false, 'error' => 'Unauthorized', 'proxies' => []], 403);
            }
            $settings = Db::readSettings();
            $dApp = is_array($settings['desktopApp'] ?? null) ? $settings['desktopApp'] : [];
            $rawProxies = is_array($dApp['proxies'] ?? null) ? $dApp['proxies'] : [];
            $activeProxies = [];
            foreach ($rawProxies as $p) {
                if (!is_array($p) || empty($p['enabled']) || empty($p['host']) || empty($p['port'])) {
                    continue;
                }
                $activeProxies[] = [
                    'id' => (string)($p['id'] ?? ('px_' . count($activeProxies))),
                    'name' => (string)($p['name'] ?? 'PakFlow Proxy'),
                    'country' => (string)($p['country'] ?? ''),
                    'protocol' => in_array(strtolower((string)($p['protocol'] ?? 'http')), ['http', 'https', 'socks5'], true) ? strtolower((string)$p['protocol']) : 'http',
                    'host' => (string)$p['host'],
                    'port' => (string)$p['port'],
                    'username' => (string)($p['username'] ?? ''),
                    'password' => (string)($p['password'] ?? ''),
                ];
            }
            Http::json([
                'success' => true,
                'allowCustomProxy' => !empty($dApp['allowCustomProxy']),
                'proxies' => $activeProxies,
            ]);
        }
        if ($method === 'PUT' && $path === '/admin/controls/access-policy') {
            Helpers::requireAdmin();
            self::adminUpdateAccessPolicy();
            return true;
        }
        if ($method === 'PUT' && $path === '/admin/controls/server-shuffle') {
            Helpers::requireAdmin();
            self::adminUpdateServerShuffle();
            return true;
        }
        if ($method === 'PUT' && $path === '/admin/controls/platform-slots') {
            Helpers::requireAdmin();
            self::adminUpdatePlatformSlots();
            return true;
        }
        if ($method === 'PUT' && $path === '/admin/controls/smtp') {
            Helpers::requireAdmin();
            self::adminUpdateSmtp();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/controls/smtp/test') {
            Helpers::requireAdmin();
            self::adminTestSmtp();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/maintenance/db-stats') {
            Helpers::requireAdmin();
            Http::json(['success' => true, 'stats' => \App\DbMaintenance::getStats()]);
        }
        if ($method === 'POST' && $path === '/admin/maintenance/db-cleanup') {
            Helpers::requireAdmin();
            $body = Http::body();
            $days = isset($body['keepDays']) && is_numeric($body['keepDays']) ? max(1, min(90, (int)$body['keepDays'])) : 7;
            $stripThumbs = array_key_exists('stripOldThumbnails', $body) ? (bool)$body['stripOldThumbnails'] : true;
            $optimize = array_key_exists('optimizeTables', $body) ? (bool)$body['optimizeTables'] : true;
            $report = \App\DbMaintenance::run($days, $stripThumbs, $optimize);
            $stats = \App\DbMaintenance::getStats();
            Http::json([
                'success' => true,
                'message' => "Cleanup done! Reclaimed {$report['reclaimedMB']} MB (Now {$report['afterMB']} MB · Stripped {$report['strippedThumbnails']} old thumbnails · Pruned " . ($report['deletedEvents'] + $report['deletedLiveActivity'] + $report['deletedSessionsByIp']) . " old log rows).",
                'report' => $report,
                'stats' => $stats,
            ]);
        }
        if ($method === 'POST' && $path === '/admin/controls/reshuffle-now') {
            Helpers::requireAdmin();
            self::adminReshuffleNow();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/controls/assign-servers-equally') {
            Helpers::requireAdmin();
            self::adminAssignServersEqually();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/controls/message-template') {
            Helpers::requireAdmin();
            $settings = Db::readSettings();
            $defaults = Db::defaultSettings();
            Http::json([
                'success' => true,
                'template' => (string)($settings['welcomeMessageTemplate'] ?? $defaults['welcomeMessageTemplate']),
                'resellerTemplate' => (string)($settings['resellerWelcomeTemplate'] ?? $defaults['resellerWelcomeTemplate']),
            ]);
        }
        if ($method === 'PUT' && $path === '/admin/controls/message-template') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $savedAny = false;
            if (array_key_exists('template', $body)) {
                $tpl = trim((string)$body['template']);
                if ($tpl === '' || mb_strlen($tpl) > 4000) {
                    Http::json(['success' => false, 'message' => 'Template text cannot be empty'], 400);
                }
                $settings['welcomeMessageTemplate'] = $tpl;
                $savedAny = true;
            }
            if (array_key_exists('resellerTemplate', $body)) {
                $rtpl = trim((string)$body['resellerTemplate']);
                if ($rtpl === '' || mb_strlen($rtpl) > 4000) {
                    Http::json(['success' => false, 'message' => 'Reseller template text cannot be empty'], 400);
                }
                $settings['resellerWelcomeTemplate'] = $rtpl;
                $savedAny = true;
            }
            if (!$savedAny) {
                Http::json(['success' => false, 'message' => 'Template text cannot be empty'], 400);
            }
            Db::writeSettings($settings);
            $defaults = Db::defaultSettings();
            Http::json([
                'success' => true,
                'message' => 'Message template saved successfully!',
                'template' => (string)($settings['welcomeMessageTemplate'] ?? $defaults['welcomeMessageTemplate']),
                'resellerTemplate' => (string)($settings['resellerWelcomeTemplate'] ?? $defaults['resellerWelcomeTemplate']),
            ]);
        }
        if ($method === 'POST' && $path === '/admin/upload-extension') {
            Helpers::requireAdmin();
            self::uploadExtension();
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/extensions/chat-tools/download', '/extensions/chat-tools'], true)) {
            Http::json(['success' => false, 'disabled' => true, 'error' => 'ToolDisabled', 'message' => 'AI Chat Tools extension has been removed. Only Google Flow is active.'], 410);
        }
        if ($method === 'GET' && in_array($path, ['/extensions/flow/download', '/extensions/flow'], true)) {
            self::downloadExtension('flow');
            return true;
        }
        if ($method === 'GET' && preg_match('#^/(?:extensions/([^/]+)/download|extensions/download/([^/]+)|download/extension/([^/]+))$#', $path, $m)) {
            $rawType = strtolower($m[1] ?: ($m[2] ?: $m[3]));
            if (!in_array($rawType, ['flow', 'googleflow', 'video'], true)) {
                Http::json(['success' => false, 'disabled' => true, 'error' => 'ToolDisabled', 'message' => 'Only Google Flow extension is available.'], 410);
            }
            self::downloadExtension('flow');
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/flow-auto-login/download', '/flow-extension/download'], true)) {
            self::downloadExtension('flow');
            return true;
        }

        // Surfshark
        if ($method === 'GET' && in_array($path, ['/surfshark/stream', '/admin/surfshark-codes/stream'], true)) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-store, no-cache, must-revalidate, no-transform');
            header('X-Accel-Buffering: no');
            $settings = Db::readSettings();
            $codes = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $pendingCount = count(array_filter($codes, fn($c) => ($c['status'] ?? 'pending') === 'pending'));
            echo "retry: 30000\ndata: " . json_encode([
                'type' => 'init',
                'codes' => $codes,
                'pendingCount' => $pendingCount,
                'timestamp' => (int)round(microtime(true) * 1000),
            ], JSON_UNESCAPED_SLASHES) . "\n\n";
            exit;
        }
        if ($method === 'POST' && in_array($path, ['/surfshark/login-code', '/surfshark/code'], true)) {
            self::surfsharkLoginCode();
            return true;
        }
        if ($method === 'GET' && preg_match('#^/surfshark/code-status/([^/]+)$#', $path, $m)) {
            header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            $settings = Db::readSettings();
            $list = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $id = $m[1];
            foreach ($list as $item) {
                if (($item['id'] ?? '') === $id || ($item['code'] ?? '') === $id) {
                    Http::json([
                        'success' => true,
                        'id' => $item['id'],
                        'code' => $item['code'],
                        'status' => $item['status'] ?? 'pending',
                        'completedAt' => $item['completedAt'] ?? null,
                    ]);
                }
            }
            Http::json(['success' => false, 'error' => 'NotFound'], 404);
        }
        if ($method === 'GET' && in_array($path, ['/admin/surfshark-codes', '/surfshark/codes'], true)) {
            if ($path === '/admin/surfshark-codes') {
                Helpers::requireAdmin();
            }
            header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            $settings = Db::readSettings();
            $codes = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $pendingCount = count(array_filter($codes, fn($c) => ($c['status'] ?? 'pending') === 'pending'));
            Http::json(['success' => true, 'codes' => $codes, 'pendingCount' => $pendingCount]);
        }
        if ($method === 'PUT' && preg_match('#^/admin/surfshark-codes/([^/]+)/status$#', $path, $m)) {
            Helpers::requireAdmin();
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $body = Http::body();
            $status = (string)($body['status'] ?? 'done');
            $settings = Db::readSettings();
            $list = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $id = $m[1];
            foreach ($list as $i => $item) {
                if (($item['id'] ?? '') === $id || ($item['code'] ?? '') === $id) {
                    $list[$i]['status'] = $status ?: 'done';
                    $list[$i]['completedAt'] = $list[$i]['status'] === 'done' ? Db::isoNow() : null;
                    $settings['surfsharkCodes'] = $list;
                    Db::writeSettings($settings);
                    $upper = strtoupper((string)$list[$i]['status']);
                    Http::json([
                        'success' => true,
                        'message' => "Code {$list[$i]['code']} marked as $upper!",
                        'entry' => $list[$i],
                        'codes' => $list,
                    ]);
                }
            }
            Http::json(['success' => false, 'message' => 'Surfshark code entry not found'], 404);
        }
        if ($method === 'DELETE' && preg_match('#^/admin/surfshark-codes/([^/]+)$#', $path, $m)) {
            Helpers::requireAdmin();
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $id = $m[1];
            $settings = Db::readSettings();
            $list = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $settings['surfsharkCodes'] = array_values(array_filter($list, fn($x) => ($x['id'] ?? '') !== $id && ($x['code'] ?? '') !== $id));
            Db::writeSettings($settings);
            Http::json(['success' => true, 'message' => 'Code removed', 'codes' => $settings['surfsharkCodes']]);
        }
        if ($method === 'DELETE' && $path === '/admin/surfshark-codes') {
            Helpers::requireAdmin();
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $mode = (string)Http::query('mode', 'completed');
            $settings = Db::readSettings();
            $list = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
            $settings['surfsharkCodes'] = $mode === 'all'
                ? []
                : array_values(array_filter($list, fn($x) => ($x['status'] ?? 'pending') === 'pending'));
            Db::writeSettings($settings);
            Http::json([
                'success' => true,
                'message' => $mode === 'all' ? 'All Surfshark codes cleared!' : 'Completed codes cleared!',
                'codes' => $settings['surfsharkCodes'],
            ]);
        }

        return false;
    }

    private static function adminStats(): void
    {
        $now = time();
        $nowIso = Db::isoNow();
        $activeCount = 0;
        $expiredCount = 0;
        $suspendedCount = 0;
        $planBreakdown = ['vibe' => 0, 'plus' => 0, 'pro' => 0, 'max' => 0, 'ultra' => 0, 'starter' => 0, 'free' => 0];

        if (\App\Database::isEnabled()) {
            $pdo = \App\Database::pdo();
            $stAgg = $pdo->prepare(
                "SELECT
                    COUNT(*) AS total_users,
                    SUM(CASE WHEN LOWER(status) = 'suspended' OR COALESCE(is_locked, 0) = 1 THEN 1 ELSE 0 END) AS suspended_users,
                    SUM(CASE WHEN LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND plan_expires_at IS NOT NULL AND plan_expires_at > ? THEN 1 ELSE 0 END) AS active_users,
                    SUM(CASE WHEN LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND (plan_expires_at IS NULL OR plan_expires_at <= ?) THEN 1 ELSE 0 END) AS expired_users,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' AND LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND plan_expires_at IS NOT NULL AND plan_expires_at > ? THEN 1 ELSE 0 END) AS active_demo_users,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' THEN 1 ELSE 0 END) AS total_demo_users
                 FROM users"
            );
            $stAgg->execute([$nowIso, $nowIso, $nowIso]);
            $agg = $stAgg->fetch() ?: [];
            $planRows = $pdo->query('SELECT LOWER(COALESCE(plan, "free")) AS p, COUNT(*) AS c FROM users GROUP BY LOWER(COALESCE(plan, "free"))')->fetchAll();
            foreach ($planRows as $pr) {
                $p = (string)($pr['p'] ?? 'free');
                $planBreakdown[$p] = (int)($pr['c'] ?? 0);
            }
            Http::json([
                'totalUsers' => (int)($agg['total_users'] ?? 0),
                'activeSubscribers' => (int)($agg['active_users'] ?? 0),
                'activeDemoUsers' => (int)($agg['active_demo_users'] ?? 0),
                'totalDemoUsers' => (int)($agg['total_demo_users'] ?? 0),
                'expiredUsers' => (int)($agg['expired_users'] ?? 0),
                'suspendedUsers' => (int)($agg['suspended_users'] ?? 0),
                'planBreakdown' => $planBreakdown,
            ]);
        }

        $users = Db::readUsers();
        $activeDemoCount = 0;
        $totalDemoCount = 0;
        foreach ($users as $u) {
            $p = strtolower((string)($u['plan'] ?? 'free'));
            $isDemoU = ($p === 'demo' || !empty($u['isDemo']));
            if ($isDemoU) {
                $totalDemoCount++;
            }
            $planBreakdown[$p] = ($planBreakdown[$p] ?? 0) + 1;
            if (($u['status'] ?? '') === 'suspended' || !empty($u['isLocked'])) {
                $suspendedCount++;
            } else {
                $exp = !empty($u['planExpiresAt']) ? (strtotime((string)$u['planExpiresAt']) ?: 0) : 0;
                if ($exp > $now) {
                    $activeCount++;
                    if ($isDemoU) {
                        $activeDemoCount++;
                    }
                } else {
                    $expiredCount++;
                }
            }
        }

        Http::json([
            'totalUsers' => count($users),
            'activeSubscribers' => $activeCount,
            'activeDemoUsers' => $activeDemoCount,
            'totalDemoUsers' => $totalDemoCount,
            'expiredUsers' => $expiredCount,
            'suspendedUsers' => $suspendedCount,
            'planBreakdown' => $planBreakdown,
        ]);
    }

    private static function adminUsersList(): void
    {
        $q = Http::query('q');
        $plan = Http::query('plan');
        $status = Http::query('status');
        $addedByFilter = trim((string)(Http::query('addedBy') ?? ''));
        $devicesFilter = strtolower(trim((string)(Http::query('devices') ?? 'all')));
        $resellerIdFilter = trim((string)(Http::query('resellerId') ?? ''));
        $rawPage = Http::query('page');
        $rawLimit = Http::query('limit');
        $isPaginated = ($rawPage !== null || $rawLimit !== null);
        $page = max(1, (int)($rawPage ?? 1));
        $limit = $isPaginated ? max(10, min(500, (int)($rawLimit ?? 50))) : 0;
        $offset = $isPaginated ? (($page - 1) * $limit) : 0;
        $now = time();
        $nowIso = Db::isoNow();

        if (\App\Database::isEnabled()) {
            $pdo = \App\Database::pdo();
            $stStats = $pdo->prepare(
                "SELECT
                    COUNT(*) AS total_users,
                    SUM(CASE WHEN LOWER(status) = 'suspended' OR COALESCE(is_locked, 0) = 1 THEN 1 ELSE 0 END) AS suspended_users,
                    SUM(CASE WHEN LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND LOWER(plan) NOT IN ('basic', 'free') AND plan_expires_at IS NOT NULL AND plan_expires_at > ? THEN 1 ELSE 0 END) AS active_users,
                    SUM(CASE WHEN LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND LOWER(plan) NOT IN ('basic', 'free') AND (plan_expires_at IS NULL OR plan_expires_at <= ?) THEN 1 ELSE 0 END) AS expired_users,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' AND LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND plan_expires_at IS NOT NULL AND plan_expires_at > ? THEN 1 ELSE 0 END) AS active_demo_users,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' AND reseller_id IS NOT NULL AND LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND plan_expires_at IS NOT NULL AND plan_expires_at > ? THEN 1 ELSE 0 END) AS active_demo_reseller,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' AND reseller_id IS NULL THEN 1 ELSE 0 END) AS total_demo_site,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' AND reseller_id IS NOT NULL THEN 1 ELSE 0 END) AS total_demo_reseller,
                    SUM(CASE WHEN LOWER(COALESCE(plan, '')) = 'demo' THEN 1 ELSE 0 END) AS total_demo_users,
                    SUM(CASE WHEN extra_json LIKE '%\"maxDevices\"%' AND CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.maxDevices')), '1') AS UNSIGNED) > 1 THEN 1 ELSE 0 END) AS multi_device_users
                 FROM users"
            );
            $stStats->execute([$nowIso, $nowIso, $nowIso, $nowIso]);
            $sRow = $stStats->fetch() ?: [];
            $activeDemoAll = (int)($sRow['active_demo_users'] ?? 0);
            $activeDemoRes = (int)($sRow['active_demo_reseller'] ?? 0);
            $stats = [
                'total' => (int)($sRow['total_users'] ?? 0),
                'active' => (int)($sRow['active_users'] ?? 0),
                'activeDemo' => $activeDemoAll,
                'activeDemoReseller' => $activeDemoRes,
                'activeDemoSite' => max(0, $activeDemoAll - $activeDemoRes),
                'totalDemoSite' => (int)($sRow['total_demo_site'] ?? 0),
                'totalDemoReseller' => (int)($sRow['total_demo_reseller'] ?? 0),
                'totalDemo' => (int)($sRow['total_demo_users'] ?? 0),
                'expired' => (int)($sRow['expired_users'] ?? 0),
                'suspended' => (int)($sRow['suspended_users'] ?? 0),
                'multiDevice' => (int)($sRow['multi_device_users'] ?? 0),
            ];

            $where = [];
            $params = [];
            if ($q !== null && trim((string)$q) !== '') {
                $like = '%' . strtolower(trim((string)$q)) . '%';
                $where[] = '(LOWER(name) LIKE ? OR LOWER(email) LIKE ? OR LOWER(username) LIKE ?)';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if ($plan !== null && $plan !== '' && $plan !== 'all') {
                $where[] = 'LOWER(plan) = ?';
                $params[] = strtolower((string)$plan);
            }
            if ($status !== null && $status !== '' && $status !== 'all') {
                $stLower = strtolower((string)$status);
                if ($stLower === 'suspended') {
                    $where[] = "(LOWER(status) = 'suspended' OR COALESCE(is_locked, 0) = 1)";
                } elseif ($stLower === 'expired') {
                    $where[] = "(LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND (plan_expires_at IS NULL OR plan_expires_at <= ?))";
                    $params[] = $nowIso;
                } elseif ($stLower === 'expiring') {
                    $sevenDaysIso = Db::isoNow(7 * 86400);
                    $where[] = "(LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND LOWER(plan) NOT IN ('basic', 'free') AND plan_expires_at IS NOT NULL AND plan_expires_at > ? AND plan_expires_at <= ?)";
                    $params[] = $nowIso;
                    $params[] = $sevenDaysIso;
                } elseif ($stLower === 'active') {
                    $where[] = "(LOWER(status) <> 'suspended' AND COALESCE(is_locked, 0) = 0 AND plan_expires_at IS NOT NULL AND plan_expires_at > ?)";
                    $params[] = $nowIso;
                } else {
                    $where[] = 'LOWER(status) = ?';
                    $params[] = $stLower;
                }
            }
            if ($addedByFilter !== '' && strtolower($addedByFilter) !== 'all') {
                $abLow = strtolower($addedByFilter);
                if ($abLow === 'admin') {
                    $where[] = "(reseller_id IS NULL AND (extra_json IS NULL OR extra_json = '' OR extra_json NOT LIKE '%\"addedBy\"%' OR LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.addedBy')), 'admin')) IN ('', 'null', 'admin')))";
                } else {
                    $where[] = "LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.addedBy')), '')) = ?";
                    $params[] = $abLow;
                }
            }
            if ($devicesFilter === 'multi') {
                $where[] = "(extra_json LIKE '%\"maxDevices\"%' AND CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.maxDevices')), '1') AS UNSIGNED) > 1)";
            } elseif ($devicesFilter === 'single') {
                $where[] = "(extra_json IS NULL OR extra_json = '' OR extra_json NOT LIKE '%\"maxDevices\"%' OR CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.maxDevices')), '1') AS UNSIGNED) <= 1)";
            }
            if ($resellerIdFilter !== '' && ctype_digit($resellerIdFilter)) {
                $where[] = 'reseller_id = ?';
                $params[] = (int)$resellerIdFilter;
            }

            $whereSql = !empty($where) ? (' WHERE ' . implode(' AND ', $where)) : '';
            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $whereSql);
            $countStmt->execute($params);
            $totalFiltered = (int)$countStmt->fetchColumn();

            $sql = 'SELECT id, name, username, email, plain_password_hint, plan, credits, credits_total, plan_expires_at, status, is_locked, reseller_id, created_at, extra_json FROM users'
                . $whereSql
                . ' ORDER BY created_at DESC, id DESC';
            if ($isPaginated) {
                $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $users = [];
            while ($r = $stmt->fetch()) {
                $extraRaw = (string)($r['extra_json'] ?? '');
                $deviceSwitchCount = 0;
                $maxDevicesRow = 1;
                $resellerName = null;
                $requestedDays = null;
                $demoHours = null;
                $addedByRow = '';
                $isDemoFlag = strtolower((string)($r['plan'] ?? '')) === 'demo';
                if ($extraRaw !== '') {
                    $extra = json_decode($extraRaw, true);
                    if (is_array($extra)) {
                        $deviceSwitchCount = (int)($extra['deviceSwitchCount'] ?? 0);
                        $maxDevicesRow = max(1, min(50, (int)($extra['maxDevices'] ?? 1)));
                        $resellerName = $extra['resellerName'] ?? null;
                        $requestedDays = $extra['requestedDays'] ?? null;
                        $demoHours = isset($extra['demoHours']) ? (float)$extra['demoHours'] : null;
                        $addedByRow = trim((string)($extra['addedBy'] ?? ''));
                        if (!empty($extra['isDemo'])) $isDemoFlag = true;
                    }
                }
                if ($addedByRow === '' && ($r['reseller_id'] === null || $r['reseller_id'] === '')) {
                    $addedByRow = 'Admin';
                }
                $expRaw = $r['plan_expires_at'] ?? null;
                $daysRem = 0;
                $remSec = 0;
                if ($expRaw) {
                    $expTs = strtotime((string)$expRaw);
                    if ($expTs !== false && $expTs > $now) {
                        $remSec = $expTs - $now;
                        $daysRem = max(0, (int)ceil($remSec / 86400));
                    }
                }
                $rowOut = [
                    'id' => (int)$r['id'],
                    'name' => (string)($r['name'] ?? ''),
                    'username' => (string)($r['username'] ?? ''),
                    'email' => (string)($r['email'] ?? ''),
                    'plainPasswordHint' => $r['plain_password_hint'],
                    'plan' => (string)($r['plan'] ?? 'basic'),
                    'credits' => (int)($r['credits'] ?? 0),
                    'creditsTotal' => (int)($r['credits_total'] ?? 0),
                    'planExpiresAt' => $expRaw,
                    'daysRemaining' => $daysRem,
                    'remainingSeconds' => $remSec,
                    'isDemo' => $isDemoFlag,
                    'demoHours' => $demoHours,
                    'maxDevices' => $maxDevicesRow,
                    'status' => ($isDemoFlag && $remSec <= 0 && strtolower((string)($r['status'] ?? 'active')) !== 'suspended') ? 'expired' : (string)($r['status'] ?? 'active'),
                    'isLocked' => !empty($r['is_locked']),
                    'deviceSwitchCount' => $deviceSwitchCount,
                    'addedBy' => $addedByRow !== '' ? $addedByRow : ($resellerName ?: 'Admin'),
                    'createdAt' => $r['created_at'],
                ];
                if ($r['reseller_id'] !== null && $r['reseller_id'] !== '') {
                    $rowOut['resellerId'] = (int)$r['reseller_id'];
                }
                if ($resellerName !== null) {
                    $rowOut['resellerName'] = $resellerName;
                }
                if ($requestedDays !== null) {
                    $rowOut['requestedDays'] = (int)$requestedDays;
                }
                $users[] = $rowOut;
            }
            $totalPages = $isPaginated ? max(1, (int)ceil($totalFiltered / $limit)) : 1;
            $addedByOptions = ['Admin'];
            try {
                $abRows = $pdo->query("SELECT DISTINCT TRIM(JSON_UNQUOTE(JSON_EXTRACT(extra_json, '$.addedBy'))) AS ab FROM users WHERE extra_json LIKE '%\"addedBy\"%'")->fetchAll();
                foreach ($abRows as $abr) {
                    $v = trim((string)($abr['ab'] ?? ''));
                    if ($v !== '' && strtolower($v) !== 'null' && strtolower($v) !== 'admin' && !in_array($v, $addedByOptions, true)) {
                        $addedByOptions[] = $v;
                    }
                }
            } catch (\Throwable $_abErr) {}
            Http::json([
                'users' => $users,
                'total' => $totalFiltered,
                'totalFiltered' => $totalFiltered,
                'page' => $page,
                'limit' => $isPaginated ? $limit : count($users),
                'totalPages' => $totalPages,
                'stats' => $stats,
                'addedByOptions' => $addedByOptions,
            ]);
        }

        $rawUsers = Db::readUsers();
        $withTs = [];
        $stats = ['total' => count($rawUsers), 'active' => 0, 'activeDemo' => 0, 'activeDemoSite' => 0, 'activeDemoReseller' => 0, 'totalDemoSite' => 0, 'totalDemoReseller' => 0, 'totalDemo' => 0, 'expired' => 0, 'suspended' => 0, 'multiDevice' => 0];
        foreach ($rawUsers as $u) {
            $expRaw = $u['planExpiresAt'] ?? null;
            $daysRem = 0;
            $remSec = 0;
            if ($expRaw) {
                $expTs = strtotime((string)$expRaw);
                if ($expTs !== false && $expTs > $now) {
                    $remSec = $expTs - $now;
                    $daysRem = max(0, (int)ceil($remSec / 86400));
                }
            }
            $stLower = strtolower((string)($u['status'] ?? 'active'));
            $plLower = strtolower((string)($u['plan'] ?? 'basic'));
            $isDemoFlag = ($plLower === 'demo') || !empty($u['isDemo']);
            if ($isDemoFlag) {
                $stats['totalDemo']++;
                if (!empty($u['resellerId'])) {
                    $stats['totalDemoReseller']++;
                } else {
                    $stats['totalDemoSite']++;
                }
            }
            if ($stLower === 'suspended' || !empty($u['isLocked'])) {
                $stats['suspended']++;
            } elseif ($plLower !== 'basic' && $plLower !== 'free' && $remSec > 0) {
                $stats['active']++;
                if ($isDemoFlag) {
                    $stats['activeDemo']++;
                    if (!empty($u['resellerId'])) {
                        $stats['activeDemoReseller']++;
                    } else {
                        $stats['activeDemoSite']++;
                    }
                }
            } elseif ($plLower !== 'basic' && $plLower !== 'free' && $remSec <= 0) {
                $stats['expired']++;
            }

            $ts = !empty($u['createdAt']) ? (strtotime((string)$u['createdAt']) ?: 0) : 0;
            $rowOut = [
                'id' => $u['id'],
                'name' => $u['name'] ?? '',
                'username' => $u['username'] ?? '',
                'email' => $u['email'] ?? '',
                'plainPasswordHint' => $u['plainPasswordHint'] ?? null,
                'plan' => $u['plan'] ?? 'basic',
                'credits' => (int)($u['credits'] ?? 0),
                'creditsTotal' => (int)($u['creditsTotal'] ?? 0),
                'planExpiresAt' => $expRaw,
                'daysRemaining' => $daysRem,
                'remainingSeconds' => $remSec,
                'isDemo' => $isDemoFlag,
                'demoHours' => isset($u['demoHours']) ? (float)$u['demoHours'] : null,
                'maxDevices' => Helpers::getUserMaxDevices($u),
                'status' => ($isDemoFlag && $remSec <= 0 && $stLower !== 'suspended') ? 'expired' : ($u['status'] ?? 'active'),
                'isLocked' => !empty($u['isLocked']),
                'deviceSwitchCount' => (int)($u['deviceSwitchCount'] ?? 0),
                'maxDevices' => max(1, (int)($u['maxDevices'] ?? 1)),
                'createdAt' => $u['createdAt'] ?? null,
            ];
            if ($rowOut['maxDevices'] > 1) {
                $stats['multiDevice']++;
            }
            if (isset($u['resellerId'])) $rowOut['resellerId'] = $u['resellerId'];
            if (isset($u['resellerName'])) $rowOut['resellerName'] = $u['resellerName'];
            if (isset($u['requestedDays'])) $rowOut['requestedDays'] = $u['requestedDays'];
            $withTs[] = ['copy' => $rowOut, 'ts' => $ts];
        }
        usort($withTs, fn($a, $b) => $b['ts'] <=> $a['ts']);
        $users = array_map(fn($x) => $x['copy'], $withTs);

        if ($q !== null && trim((string)$q) !== '') {
            $query = strtolower(trim((string)$q));
            $users = array_values(array_filter($users, function ($u) use ($query) {
                return str_contains(strtolower((string)($u['name'] ?? '')), $query)
                    || str_contains(strtolower((string)($u['email'] ?? '')), $query)
                    || str_contains(strtolower((string)($u['username'] ?? '')), $query);
            }));
        }
        if ($plan !== null && $plan !== '' && $plan !== 'all') {
            $planLower = strtolower((string)$plan);
            $users = array_values(array_filter($users, fn($u) => strtolower((string)($u['plan'] ?? '')) === $planLower));
        }
        if ($status !== null && $status !== '' && $status !== 'all') {
            $statusLower = strtolower((string)$status);
            $users = array_values(array_filter($users, function ($u) use ($statusLower) {
                $st = strtolower((string)($u['status'] ?? 'active'));
                $days = (int)($u['daysRemaining'] ?? 0);
                if ($statusLower === 'suspended') {
                    return $st === 'suspended' || !empty($u['isLocked']);
                }
                if ($statusLower === 'expired') {
                    return $st !== 'suspended' && empty($u['isLocked']) && $days <= 0;
                }
                if ($statusLower === 'expiring') {
                    $pl = strtolower((string)($u['plan'] ?? 'basic'));
                    return $st !== 'suspended' && empty($u['isLocked']) && !in_array($pl, ['basic', 'free'], true) && $days > 0 && $days <= 7;
                }
                if ($statusLower === 'active') {
                    return $st !== 'suspended' && empty($u['isLocked']) && $days > 0;
                }
                return $st === $statusLower;
            }));
        }
        if ($devicesFilter === 'multi') {
            $users = array_values(array_filter($users, fn($u) => ((int)($u['maxDevices'] ?? 1)) > 1));
        } elseif ($devicesFilter === 'single') {
            $users = array_values(array_filter($users, fn($u) => ((int)($u['maxDevices'] ?? 1)) <= 1));
        }
        if ($resellerIdFilter !== '' && ctype_digit($resellerIdFilter)) {
            $ridInt = (int)$resellerIdFilter;
            $users = array_values(array_filter($users, fn($u) => isset($u['resellerId']) && (int)$u['resellerId'] === $ridInt));
        }

        $totalFiltered = count($users);
        $totalPages = $isPaginated ? max(1, (int)ceil($totalFiltered / $limit)) : 1;
        if ($isPaginated) {
            $users = array_slice($users, $offset, $limit);
        }

        Http::json([
            'users' => $users,
            'total' => $totalFiltered,
            'totalFiltered' => $totalFiltered,
            'page' => $page,
            'limit' => $isPaginated ? $limit : count($users),
            'totalPages' => $totalPages,
            'stats' => $stats,
        ]);
    }

    private static function adminCreateUser(): void
    {
        $body = Http::body();
        $name = $body['name'] ?? '';
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        $plan = $body['plan'] ?? 'plus';
        $days = $body['days'] ?? 30;
        $credits = $body['credits'] ?? null;
        $status = $body['status'] ?? 'active';
        $addedBy = trim((string)($body['addedBy'] ?? ''));
        $addedBy = $addedBy !== '' ? substr(Db::sanitizeCredential($addedBy), 0, 60) : 'Admin';

        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }

        $cleanEmail = Db::sanitizeEmail($email);
        $cleanPass = Helpers::normalizePasswordForEmail($password, $cleanEmail);
        if (!$cleanEmail || !$cleanPass) {
            Http::json(['error' => 'ValidationError', 'message' => 'Valid email and password are required'], 400);
        }

        Db::unmarkUserDeleted($cleanEmail);

        $selectedPlan = strtolower((string)($plan ?: 'plus'));
        $isDemoPlan = ($selectedPlan === 'demo');
        $demoHours = null;
        $nowIso = Db::isoNow();
        if ($isDemoPlan) {
            $rawDemoHours = $body['demoHours'] ?? ($body['hours'] ?? 2);
            $demoHours = is_numeric($rawDemoHours) ? max(0.0005, min(720.0, (float)$rawDemoHours)) : 2.0;
            $demoSeconds = max(2, (int)round($demoHours * 3600));
            $planExpiresAt = Db::isoNow($demoSeconds);
            $userDays = max(1, (int)ceil($demoSeconds / 86400));
        } else {
            $userDays = (int)$days ?: 30;
            $planExpiresAt = Db::isoNow($userDays * 86400);
        }

        $planCrCfg = Helpers::getResellerPlanCredits(null, Db::readSettings());
        $planCreditsDefault = [
            'vibe' => 10000,
            'plus' => (int)$planCrCfg['pro'],
            'pro' => (int)$planCrCfg['pro'],
            'max' => (int)$planCrCfg['max'],
            'ultra' => (int)$planCrCfg['max'],
            'demo' => (int)($planCrCfg['demo'] ?? 2000),
            'starter' => 0,
            'free' => 0,
            'trial' => 0,
            'basic' => 0,
        ];
        $userCredits = ($credits !== null && $credits !== '') ? (int)$credits : ($planCreditsDefault[$selectedPlan] ?? 25000);
        $maxDevices = isset($body['maxDevices']) && is_numeric($body['maxDevices'])
            ? max(1, min(50, (int)$body['maxDevices']))
            : 1;
        $localPart = explode('@', $cleanEmail)[0] ?? 'user';

        if (\App\Database::isEnabled()) {
            $existing = Db::findUserByLoginIdentifierMysql($cleanEmail);
            if ($existing && Db::sanitizeEmail($existing['email'] ?? '') === $cleanEmail) {
                Http::json([
                    'success' => false,
                    'error' => 'Conflict',
                    'message' => "A user with email {$cleanEmail} already exists! Please use Edit to update their plan or extend days.",
                ], 409);
            }

            $newUser = [
                'id' => Db::nextUserIdMysql(),
                'name' => $name ? Db::sanitizeCredential($name) : $localPart,
                'username' => preg_replace('/[^a-zA-Z0-9_]/', '', $localPart),
                'email' => $cleanEmail,
                'passwordHash' => Db::hashPassword($cleanPass),
                'plainPasswordHint' => $cleanPass,
                'plan' => $selectedPlan,
                'isDemo' => $isDemoPlan,
                'demoHours' => $demoHours,
                'maxDevices' => $maxDevices,
                'billedDevices' => $maxDevices,
                'credits' => $userCredits,
                'creditsTotal' => $userCredits,
                'planExpiresAt' => $planExpiresAt,
                'daysRemaining' => $userDays,
                'status' => ($status === 'suspended') ? 'suspended' : 'active',
                'isLocked' => false,
                'onboardingAccepted' => true,
                'emailVerified' => true,
                'addedBy' => $addedBy,
                'createdAt' => $nowIso,
                'updatedAt' => $nowIso,
            ];
            Db::unmarkUserDeleted($cleanEmail);
            Db::upsertSingleUser($newUser);
            $safe = $newUser;
            unset($safe['passwordHash']);
            Http::json(['success' => true, 'message' => 'User created successfully', 'user' => $safe], 201);
        }

        $users = Db::readUsers();

        foreach ($users as $idx => $existing) {
            if (Db::sanitizeEmail($existing['email'] ?? '') === $cleanEmail) {
                Http::json([
                    'success' => false,
                    'error' => 'Conflict',
                    'message' => "A user with email {$cleanEmail} already exists! Please use Edit to update their plan or extend days.",
                ], 409);
            }
        }

        $newUser = [
            'id' => Db::nextUserId($users),
            'name' => $name ? Db::sanitizeCredential($name) : $localPart,
            'username' => preg_replace('/[^a-zA-Z0-9_]/', '', $localPart),
            'email' => $cleanEmail,
            'passwordHash' => Db::hashPassword($cleanPass),
            'plainPasswordHint' => $cleanPass,
            'plan' => $selectedPlan,
            'isDemo' => $isDemoPlan,
            'demoHours' => $demoHours,
            'maxDevices' => $maxDevices,
            'billedDevices' => $maxDevices,
            'credits' => $userCredits,
            'creditsTotal' => $userCredits,
            'planExpiresAt' => $planExpiresAt,
            'daysRemaining' => $userDays,
            'status' => ($status === 'suspended') ? 'suspended' : 'active',
            'isLocked' => false,
            'onboardingAccepted' => true,
            'emailVerified' => true,
            'addedBy' => $addedBy,
            'createdAt' => $nowIso,
            'updatedAt' => $nowIso,
        ];

        Db::unmarkUserDeleted($cleanEmail);
        $users[] = $newUser;
        Db::writeUsers($users, ['immediate' => true]);
        $safe = $newUser;
        unset($safe['passwordHash']);
        Http::json(['success' => true, 'message' => 'User created successfully', 'user' => $safe], 201);
    }

    private static function adminUpdateUser(int $userId): void
    {
        $body = Http::body();
        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $index = -1;
        if ($useMysqlFast) {
            $user = Db::findUserByIdMysql($userId);
            if (!$user) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
        } else {
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    $index = $i;
                    break;
                }
            }
            if ($index === -1) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
            $user = $users[$index];
        }
        if (array_key_exists('name', $body)) $user['name'] = Db::sanitizeCredential($body['name']);
        if (array_key_exists('addedBy', $body)) {
            $abUpd = trim((string)$body['addedBy']);
            $user['addedBy'] = $abUpd !== '' ? substr(Db::sanitizeCredential($abUpd), 0, 60) : 'Admin';
        }
        if (array_key_exists('email', $body)) {
            $nextEmail = Db::sanitizeEmail($body['email']);
            if ($nextEmail !== '' && $nextEmail !== Db::sanitizeEmail($user['email'] ?? '')) {
                $user['email'] = $nextEmail;
                $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
            } elseif ($nextEmail !== '') {
                $user['email'] = $nextEmail;
            }
        }
        if (array_key_exists('plan', $body)) {
            $user['plan'] = strtolower((string)$body['plan']);
            $user['isDemo'] = ($user['plan'] === 'demo');
        }
        if (array_key_exists('status', $body)) {
            $nextStatus = strtolower(trim((string)$body['status']));
            $user['status'] = $nextStatus !== '' ? $nextStatus : $body['status'];
            if ($nextStatus === 'active') {
                $user['isLocked'] = false;
                $user['lockReason'] = null;
                $user['suspendedBy'] = null;
            } elseif ($nextStatus === 'suspended') {
                $user['isLocked'] = true;
                $user['suspendedBy'] = 'admin';
                $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
                $user['activeDeviceSessions'] = [];
                if (empty($user['suspensionSnapshot']) || !is_array($user['suspensionSnapshot'])) {
                    $snap = self::captureUserSuspensionSnapshot((int)($user['id'] ?? $userId), 'Suspended by Admin (Users Panel)');
                    $user['suspensionSnapshot'] = $snap;
                    $hist = is_array($user['suspensionHistory'] ?? null) ? $user['suspensionHistory'] : [];
                    array_unshift($hist, $snap);
                    $user['suspensionHistory'] = array_slice($hist, 0, 5);
                }
            }
        }
        if (array_key_exists('credits', $body)) {
            $nextCr = max(0, (int)$body['credits']);
            $user['credits'] = $nextCr;
            if (array_key_exists('creditsTotal', $body)) {
                $user['creditsTotal'] = max($nextCr, (int)$body['creditsTotal']);
            } elseif ($nextCr > (int)($user['creditsTotal'] ?? 0) || (int)($user['creditsTotal'] ?? 0) <= 0) {
                $user['creditsTotal'] = $nextCr;
            }
        }
        if (array_key_exists('isLocked', $body)) {
            $user['isLocked'] = (bool)$body['isLocked'];
            if (!$user['isLocked'] && ($user['status'] ?? '') === 'locked') {
                $user['status'] = 'active';
                $user['lockReason'] = null;
            }
        }
        if (array_key_exists('maxDevices', $body) && is_numeric($body['maxDevices'])) {
            $nextMaxDev = max(1, min(50, (int)$body['maxDevices']));
            $user['maxDevices'] = $nextMaxDev;
            $user['billedDevices'] = $nextMaxDev;
            $curSess = Helpers::normalizeActiveDeviceSessions($user);
            if (count($curSess) > $nextMaxDev) {
                usort($curSess, static fn(array $a, array $b): int => ((int)($a['lastSeenAt'] ?? 0)) <=> ((int)($b['lastSeenAt'] ?? 0)));
                $user['activeDeviceSessions'] = array_values(array_slice($curSess, -$nextMaxDev));
            }
        }
        if (array_key_exists('deviceSwitchCount', $body)) {
            $user['deviceSwitchCount'] = max(0, (int)$body['deviceSwitchCount']);
        }
        if (!empty($body['resetDeviceLock'])) {
            $user['deviceSwitchCount'] = 0;
            $user['isLocked'] = false;
            if (($user['status'] ?? '') === 'locked') $user['status'] = 'active';
            $user['lockReason'] = null;
            $user['lockedAt'] = null;
            $user['activeDeviceId'] = null;
            $user['activeDeviceSessions'] = [];
            $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
            $user['resetSessionFloor'] = $user['sessionVersion'];
        }
        if (!empty($body['password'])) {
            $cleanPass = Helpers::normalizePasswordForEmail($body['password'], (string)($user['email'] ?? ''));
            if ($cleanPass !== '') {
                $user['passwordHash'] = Db::hashPassword($cleanPass);
                $user['plainPasswordHint'] = $cleanPass;
            }
        }
        if ((strtolower((string)($user['plan'] ?? '')) === 'demo') && isset($body['demoHours']) && is_numeric($body['demoHours'])) {
            $dHrs = max(0.0005, min(720.0, (float)$body['demoHours']));
            $dSec = max(2, (int)round($dHrs * 3600));
            $user['planExpiresAt'] = Db::isoNow($dSec);
            $user['daysRemaining'] = max(1, (int)ceil($dSec / 86400));
            $user['isDemo'] = true;
            $user['demoHours'] = $dHrs;
            if (($user['status'] ?? '') === 'expired') {
                $user['status'] = 'active';
            }
        } elseif (array_key_exists('days', $body)) {
            $numDays = max(0, (int)$body['days']);
            $user['planExpiresAt'] = Db::isoNow($numDays * 86400);
            $user['daysRemaining'] = $numDays;
        } elseif (array_key_exists('addDays', $body)) {
            $additional = (int)$body['addDays'];
            $currentExp = !empty($user['planExpiresAt']) ? (strtotime((string)$user['planExpiresAt']) ?: time()) : time();
            $baseTime = $currentExp > time() ? $currentExp : time();
            $newExp = gmdate('Y-m-d\TH:i:s', $baseTime + $additional * 86400) . '.000Z';
            $user['planExpiresAt'] = $newExp;
            $user['daysRemaining'] = Db::calculateDaysRemaining($newExp);
        }

        $user['updatedAt'] = Db::isoNow();
        Db::unmarkUserDeleted((string)($user['email'] ?? ''), $user['id']);
        if ($useMysqlFast) {
            Db::upsertSingleUser($user);
        } else {
            $users[$index] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }

        $safe = $user;
        unset($safe['passwordHash']);
        $safe['daysRemaining'] = Db::calculateDaysRemaining($user['planExpiresAt'] ?? null);
        Http::json(['success' => true, 'message' => 'User updated successfully', 'user' => $safe]);
    }

    private static function adminResetDeviceLock(int $userId): void
    {
        if (\App\Database::isEnabled()) {
            $user = Db::findUserByIdMysql($userId);
            if (!$user) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
            $user['deviceSwitchCount'] = 0;
            $user['isLocked'] = false;
            if (($user['status'] ?? '') === 'locked') $user['status'] = 'active';
            $user['lockReason'] = null;
            $user['lockedAt'] = null;
            $user['activeDeviceId'] = null;
            $user['activeDeviceSessions'] = [];
            $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
            $user['resetSessionFloor'] = $user['sessionVersion'];
            $user['updatedAt'] = Db::isoNow();
            Db::upsertSingleUser($user);
            $safe = $user;
            unset($safe['passwordHash']);
            $safe['daysRemaining'] = Db::calculateDaysRemaining($user['planExpiresAt'] ?? null);
            Http::json([
                'success' => true,
                'message' => "Device switch counter reset to 0 and account unlocked for {$user['email']}!",
                'user' => $safe,
            ]);
        }
        $users = Db::readUsers();
        foreach ($users as $i => $user) {
            if ((int)($user['id'] ?? 0) === $userId) {
                $user['deviceSwitchCount'] = 0;
                $user['isLocked'] = false;
                if (($user['status'] ?? '') === 'locked') $user['status'] = 'active';
                $user['lockReason'] = null;
                $user['lockedAt'] = null;
                $user['activeDeviceId'] = null;
                $user['activeDeviceSessions'] = [];
                $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
                $user['resetSessionFloor'] = $user['sessionVersion'];
                $user['updatedAt'] = Db::isoNow();
                $users[$i] = $user;
                Db::writeUsers($users, ['immediate' => true]);
                $safe = $user;
                unset($safe['passwordHash']);
                $safe['daysRemaining'] = Db::calculateDaysRemaining($user['planExpiresAt'] ?? null);
                Http::json([
                    'success' => true,
                    'message' => "Device switch counter reset to 0 and account unlocked for {$user['email']}!",
                    'user' => $safe,
                ]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
    }

    private static function adminDeleteUser(int $userId): void
    {
        if (\App\Database::isEnabled()) {
            $target = Db::findUserByIdMysql($userId);
            if (!$target) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
            Db::markUserDeleted($userId, (string)($target['email'] ?? ''));
            Helpers::purgeActiveClientSessionsForUser($userId, (string)($target['email'] ?? ''));
            Db::deleteSingleUserMysql($userId);
            if (!empty($target['resellerId'])) {
                $rid = (int)$target['resellerId'];
                $rem = Db::countUsersByResellerMysql($rid);
                \App\Database::pdo()->prepare('UPDATE resellers SET users_created = ? WHERE id = ?')->execute([$rem, $rid]);
            }
            Http::json(['success' => true, 'message' => 'User deleted successfully']);
        }
        $users = Db::readUsers();
        $target = null;
        $filtered = [];
        foreach ($users as $u) {
            if ((int)($u['id'] ?? 0) === $userId) {
                $target = $u;
            } else {
                $filtered[] = $u;
            }
        }
        if (!$target) {
            Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
        }
        Db::markUserDeleted($userId, (string)($target['email'] ?? ''));
        Helpers::purgeActiveClientSessionsForUser($userId, (string)($target['email'] ?? ''));
        Db::writeUsers($filtered, ['immediate' => true]);
        if (!empty($target['resellerId'])) {
            $rid = (int)$target['resellerId'];
            $rem = count(array_filter($filtered, static fn($u) => (int)($u['resellerId'] ?? 0) === $rid));
            $resellers = Db::readResellers();
            foreach ($resellers as $ri => $r) {
                if ((int)($r['id'] ?? 0) === $rid) {
                    $resellers[$ri]['usersCreated'] = $rem;
                    Db::writeResellers($resellers);
                    break;
                }
            }
        }
        Http::json(['success' => true, 'message' => 'User deleted successfully']);
    }

    private static function buildResetLimitUser(array $user, $credits, $days): array
    {
        $planCrCfg = Helpers::getResellerPlanCredits(null, Db::readSettings());
        $planCreditsDefault = [
            'vibe' => 10000,
            'plus' => (int)$planCrCfg['pro'],
            'pro' => (int)$planCrCfg['pro'],
            'max' => (int)$planCrCfg['max'],
            'ultra' => (int)$planCrCfg['max'],
            'demo' => (int)($planCrCfg['demo'] ?? 2000),
            'starter' => 25000,
            'free' => 25000,
            'trial' => 25000,
        ];
        $planKey = strtolower((string)($user['plan'] ?? 'plus'));
        $defaultCredits = $planCreditsDefault[$planKey] ?? 25000;
        $targetCredits = $credits !== null ? (int)$credits : $defaultCredits;
        $targetDays = $days !== null ? (int)$days : Helpers::getPlanDurationDays($planKey);

        $user['credits'] = $targetCredits;
        $user['creditsTotal'] = $targetCredits;

        $now = time();
        $expTime = !empty($user['planExpiresAt']) ? (strtotime((string)$user['planExpiresAt']) ?: 0) : 0;
        if (!$expTime || $expTime <= $now) {
            if ($planKey === 'demo') {
                $dHrs = isset($user['demoHours']) && is_numeric($user['demoHours']) ? max(0.05, (float)$user['demoHours']) : 2.0;
                $user['planExpiresAt'] = Db::isoNow((int)round($dHrs * 3600));
                $user['daysRemaining'] = 1;
            } else {
                $user['planExpiresAt'] = Db::isoNow($targetDays * 86400);
                $user['daysRemaining'] = $targetDays;
            }
        } else {
            $user['daysRemaining'] = Db::calculateDaysRemaining($user['planExpiresAt']);
        }

        $user['creditsUsed'] = 0;
        $user['used'] = 0;
        $user['quotaExhausted'] = false;
        $user['generationsCount'] = 0;
        $user['isLocked'] = false;
        $user['lockedAt'] = null;
        $user['lockReason'] = null;
        $user['activeDeviceId'] = null;
        $user['secondDeviceId'] = null;
        $user['tokens'] = [];
        $user['activeToken'] = null;
        $user['deviceSwitchCount'] = 0;
        $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
        $user['status'] = 'active';
        $user['updatedAt'] = Db::isoNow();

        return [$user, $targetCredits];
    }

    private static function applyResetLimit(array &$users, int $index, $credits, $days): array
    {
        [$user, $targetCredits] = self::buildResetLimitUser($users[$index], $credits, $days);
        $users[$index] = $user;
        Db::writeUsers($users, ['immediate' => true]);

        $safe = $user;
        unset($safe['passwordHash']);
        $safe['daysRemaining'] = Db::calculateDaysRemaining($user['planExpiresAt'] ?? null);
        return [$safe, $targetCredits];
    }

    private static function adminResetLimit(int $userId): void
    {
        $body = Http::body();
        if (\App\Database::isEnabled()) {
            $existing = Db::findUserByIdMysql($userId);
            if (!$existing) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
            [$updated, $targetCredits] = self::buildResetLimitUser($existing, $body['credits'] ?? null, $body['days'] ?? null);
            Db::upsertSingleUser($updated);
            $safe = $updated;
            unset($safe['passwordHash']);
            $safe['daysRemaining'] = Db::calculateDaysRemaining($updated['planExpiresAt'] ?? null);
            $fmt = number_format($targetCredits);
            Http::json([
                'success' => true,
                'message' => "Limit reset successfully for {$safe['email']}! Restored $fmt credits, reset device switches to 0, and unlocked account.",
                'user' => $safe,
            ]);
        }
        $users = Db::readUsers();
        foreach ($users as $i => $u) {
            if ((int)($u['id'] ?? 0) === $userId) {
                [$safe, $targetCredits] = self::applyResetLimit($users, $i, $body['credits'] ?? null, $body['days'] ?? null);
                $fmt = number_format($targetCredits);
                Http::json([
                    'success' => true,
                    'message' => "Limit reset successfully for {$safe['email']}! Restored $fmt credits, reset device switches to 0, and unlocked account.",
                    'user' => $safe,
                ]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
    }

    private static function adminBroadcast(): void
    {
        $body = Http::body();
        $current = Db::readSettings();
        $current['broadcast'] = [
            'title' => $body['title'] ?? ($current['broadcast']['title'] ?? 'Announcement'),
            'message' => $body['message'] ?? ($current['broadcast']['message'] ?? ''),
            'enabled' => array_key_exists('enabled', $body) ? (bool)$body['enabled'] : true,
            'type' => $body['type'] ?? 'info',
            'updatedAt' => Db::isoNow(),
        ];
        Db::writeSettings($current);
        Http::json(['success' => true, 'message' => 'Broadcast updated', 'broadcast' => $current['broadcast']]);
    }

    private static function adminSendEmail(): void
    {
        $body = Http::body();
        $to = trim((string)($body['to'] ?? ''));
        $target = strtolower(trim((string)($body['target'] ?? 'custom')));
        $subject = trim((string)($body['subject'] ?? ''));
        $message = (string)($body['message'] ?? '');
        $format = strtolower(trim((string)($body['format'] ?? 'html'))) === 'text' ? 'text' : 'html';

        if ($subject === '' || trim($message) === '') {
            Http::json(['success' => false, 'message' => 'Subject and message are required'], 400);
        }

        $recipients = [];
        if ($target === 'all' || $target === 'active') {
            $users = Db::readUsers();
            foreach ($users as $u) {
                $email = Db::sanitizeEmail($u['email'] ?? '');
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                if ($target === 'active') {
                    if (Helpers::isPlanBasicOrLocked($u['plan'] ?? 'basic') || Helpers::isUserPlanExpired($u)) {
                        continue;
                    }
                }
                $recipients[$email] = true;
            }
        } else {
            $parts = preg_split('/[\s,;]+/', $to) ?: [];
            foreach ($parts as $p) {
                $email = Db::sanitizeEmail($p);
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$email] = true;
                }
            }
        }

        $emailList = array_keys($recipients);
        if (empty($emailList)) {
            Http::json(['success' => false, 'message' => 'No valid recipient email addresses found'], 400);
        }

        if ($format === 'text') {
            $safeText = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
            $htmlBody = '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#f3f4f6;font-family:Inter,Arial,sans-serif;">'
                . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;">'
                . '<div style="background:linear-gradient(135deg,#6d28d9,#7c3aed);padding:24px;text-align:center;color:#ffffff;">'
                . '<div style="font-size:22px;font-weight:800;">PakFlow</div>'
                . '<div style="font-size:12px;opacity:0.9;margin-top:4px;">AI Image &amp; Video Generation</div>'
                . '</div>'
                . '<div style="padding:26px 28px;color:#374151;font-size:14.5px;line-height:1.65;">' . $safeText . '</div>'
                . '<div style="background:#f9fafb;border-top:1px solid #e5e7eb;padding:14px 24px;text-align:center;font-size:12px;color:#6b7280;">'
                . '🌐 <a href="https://flowbypak.com" style="color:#6d28d9;text-decoration:none;font-weight:600;">flowbypak.com</a> &nbsp;&nbsp; ✉️ <a href="mailto:support@flowbypak.com" style="color:#6d28d9;text-decoration:none;font-weight:600;">support@flowbypak.com</a>'
                . '</div></div></body></html>';
        } else {
            $htmlBody = $message;
        }

        $sentCount = 0;
        $failedCount = 0;
        foreach ($emailList as $recipient) {
            if (Mailer::send($recipient, $subject, $htmlBody)) {
                $sentCount++;
            } else {
                $failedCount++;
            }
        }

        if ($sentCount === 0) {
            Http::json(['success' => false, 'sentCount' => 0, 'failedCount' => $failedCount, 'message' => 'Failed to send emails. Check SMTP settings or connectivity.'], 502);
        }

        Http::json([
            'success' => true,
            'sentCount' => $sentCount,
            'failedCount' => $failedCount,
            'total' => count($emailList),
            'message' => "Sent $sentCount email(s)" . ($failedCount > 0 ? " ($failedCount failed)" : '') . '!',
        ]);
    }

    private static function adminResetLimitByEmail(): void
    {
        $body = Http::body();
        $email = $body['email'] ?? '';
        if (!$email) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email is required'], 400);
        }
        $cleanEmail = Db::sanitizeEmail($email);
        if (\App\Database::isEnabled()) {
            $existing = Db::findUserByLoginIdentifierMysql($cleanEmail);
            if (!$existing) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
            }
            [$updated, $targetCredits] = self::buildResetLimitUser($existing, $body['credits'] ?? null, $body['days'] ?? null);
            Db::upsertSingleUser($updated);
            $safe = $updated;
            unset($safe['passwordHash']);
            $safe['daysRemaining'] = Db::calculateDaysRemaining($updated['planExpiresAt'] ?? null);
            $fmt = number_format($targetCredits);
            Http::json([
                'success' => true,
                'message' => "Limit reset successfully for {$safe['email']}! Restored $fmt credits and unlocked account.",
                'user' => $safe,
            ]);
        }
        $users = Db::readUsers();
        $index = Helpers::findUserIndexByLoginIdentifier($users, $cleanEmail);
        if ($index === -1) {
            Http::json(['error' => 'NotFound', 'message' => 'User not found'], 404);
        }
        [$safe, $targetCredits] = self::applyResetLimit($users, $index, $body['credits'] ?? null, $body['days'] ?? null);
        $fmt = number_format($targetCredits);
        Http::json([
            'success' => true,
            'message' => "Limit reset successfully for {$safe['email']}! Restored $fmt credits and unlocked account.",
            'user' => $safe,
        ]);
    }

    private static function resolveEffectiveAppConfigs(array $settings): array
    {
        $defaults = Db::defaultSettings();
        $rootDir = dirname(__DIR__, 2);

        // 1) Mobile App: auto-reflect highest pushed APK version WITHOUT overriding Admin's enabled toggle!
        $defMob = is_array($defaults['mobileApp'] ?? null) ? $defaults['mobileApp'] : ['enabled' => true, 'version' => '3.5', 'forceUpdate' => false, 'releaseNotes' => '', 'downloadUrl' => '/downloads/mobile-app'];
        $mobResolved = array_merge(
            $defMob,
            is_array($settings['mobileApp'] ?? null) ? $settings['mobileApp'] : []
        );
        $apkCandidates = array_merge(
            is_dir(Db::dataDir() . DIRECTORY_SEPARATOR . 'mobile_app') ? (glob(Db::dataDir() . DIRECTORY_SEPARATOR . 'mobile_app' . DIRECTORY_SEPARATOR . '*.apk') ?: []) : [],
            glob($rootDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . '*.apk') ?: [],
            glob($rootDir . DIRECTORY_SEPARATOR . 'dist' . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . '*.apk') ?: []
        );
        $bestDiskApkVer = '';
        $bestDiskApkName = '';
        $bestDiskApkSize = '';
        foreach ($apkCandidates as $apkPath) {
            if (preg_match('/_v(\d+(?:\.\d+)*)\.apk$/i', basename($apkPath), $mm)) {
                if ($bestDiskApkVer === '' || version_compare($mm[1], $bestDiskApkVer, '>')) {
                    $bestDiskApkVer = $mm[1];
                    $bestDiskApkName = basename($apkPath);
                    $bytes = @filesize($apkPath) ?: 0;
                    if ($bytes > 0) {
                        $bestDiskApkSize = $bytes >= 1048576
                            ? (round($bytes / 1048576, 1) . ' MB')
                            : (max(1, (int)round($bytes / 1024)) . ' KB');
                    }
                }
            }
        }
        $curMobVer = ltrim(trim((string)($mobResolved['version'] ?? '')), 'vV');
        $defMobVer = ltrim(trim((string)($defMob['version'] ?? '')), 'vV');
        $curMobFile = trim((string)($mobResolved['fileName'] ?? ''));
        $curMobExistsOnDisk = $curMobFile !== '' && (
            is_file(Db::dataDir() . DIRECTORY_SEPARATOR . 'mobile_app' . DIRECTORY_SEPARATOR . $curMobFile)
            || is_file($rootDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . $curMobFile)
            || is_file($rootDir . DIRECTORY_SEPARATOR . 'dist' . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . $curMobFile)
        );
        $topMobVer = ($bestDiskApkVer !== '' && ($defMobVer === '' || version_compare($bestDiskApkVer, $defMobVer, '>='))) ? $bestDiskApkVer : $defMobVer;
        $shouldAdoptMobile = ($topMobVer !== '' && ($curMobVer === '' || version_compare($topMobVer, $curMobVer, '>')))
            || (!$curMobExistsOnDisk && $bestDiskApkName !== '' && $topMobVer !== '');
        if ($shouldAdoptMobile) {
            $mobResolved['version'] = $topMobVer;
            if ($bestDiskApkName !== '') $mobResolved['fileName'] = $bestDiskApkName;
            if ($bestDiskApkSize !== '') $mobResolved['fileSize'] = $bestDiskApkSize;
            if (!empty($defMob['releaseNotes'])) $mobResolved['releaseNotes'] = $defMob['releaseNotes'];
            $mobResolved['downloadUrl'] = '/downloads/mobile-app';
        } elseif (!empty($mobResolved['enabled']) && trim((string)($mobResolved['downloadUrl'] ?? '')) === '' && !empty($apkCandidates)) {
            $mobResolved['downloadUrl'] = '/downloads/mobile-app';
        }

        // 2) Desktop App: auto-reflect highest pushed version (Db default or desktop-app/package.json) WITHOUT overriding Admin's enabled toggle!
        $defDesk = is_array($defaults['desktopApp'] ?? null) ? $defaults['desktopApp'] : ['enabled' => true, 'version' => '1.0.17', 'downloadUrl' => '/downloads/desktop'];
        $deskResolved = array_merge(
            $defDesk,
            is_array($settings['desktopApp'] ?? null) ? $settings['desktopApp'] : []
        );
        $curDeskVer = ltrim(trim((string)($deskResolved['version'] ?? '')), 'vV');
        $topDeskVer = ltrim(trim((string)($defDesk['version'] ?? '')), 'vV');
        $pkgPath = $rootDir . DIRECTORY_SEPARATOR . 'desktop-app' . DIRECTORY_SEPARATOR . 'package.json';
        if (is_file($pkgPath)) {
            $pkg = json_decode((string)@file_get_contents($pkgPath), true);
            $pkgVer = is_array($pkg) ? ltrim(trim((string)($pkg['version'] ?? '')), 'vV') : '';
            if ($pkgVer !== '' && ($topDeskVer === '' || version_compare($pkgVer, $topDeskVer, '>'))) {
                $topDeskVer = $pkgVer;
            }
        }
        $displayTopDeskVer = preg_replace('/^(\d+\.\d+)\.0$/', '$1', $topDeskVer);
        if ($topDeskVer !== '' && ($curDeskVer === '' || version_compare($topDeskVer, $curDeskVer, '>') || $curDeskVer === $topDeskVer)) {
            $deskResolved['version'] = $displayTopDeskVer;
            $deskResolved['fileName'] = 'PakFlow-Setup-' . $topDeskVer . '.exe';
            if (!empty($defDesk['downloadUrl'])) {
                $deskResolved['downloadUrl'] = preg_replace('/PakFlow-Setup-[0-9.]+\\.exe/i', 'PakFlow-Setup-' . $topDeskVer . '.exe', (string)$defDesk['downloadUrl']);
            }
            if (!empty($defDesk['updateFeedUrl'])) $deskResolved['updateFeedUrl'] = $defDesk['updateFeedUrl'];
            if (!empty($defDesk['releaseNotes'])) $deskResolved['releaseNotes'] = $defDesk['releaseNotes'];
        }
        if (!empty($deskResolved['enabled']) && trim((string)($deskResolved['downloadUrl'] ?? '')) === '') {
            $deskResolved['downloadUrl'] = '/downloads/desktop';
        }

        return [
            'mobileApp' => $mobResolved,
            'desktopApp' => $deskResolved,
        ];
    }

    private static function publicSettings(): void
    {
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings();
        $rev = Db::getDbRevision();
        $eff = self::resolveEffectiveAppConfigs($settings);
        $mobResolved = $eff['mobileApp'];
        $deskResolved = $eff['desktopApp'];
        unset($deskResolved['proxies'], $deskResolved['updateFeedUrl']);
        if (!empty($deskResolved['enabled']) || !empty($deskResolved['downloadUrl'])) {
            $deskResolved['downloadUrl'] = '/downloads/desktop';
        }
        $flowExt = $settings['extensions']['flow'] ?? ($defaults['extensions']['flow'] ?? []);
        $extRange = Helpers::getAllowedExtVersionRange($settings);
        $rawAccessPolicy = array_merge($defaults['accessPolicy'], is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []);
        $pubReqUser = (!empty($rawAccessPolicy['disableAllExtensions']) && !empty($settings['platformSlotRouting']['resellerExtBypass']))
            ? Helpers::resolveRequestUserForCutoffCheck()
            : null;
        if (is_array($pubReqUser)) {
            Helpers::stampResellerExtBypassIp($pubReqUser, $settings);
        }
        $effectiveAccessPolicy = Helpers::resolveEffectiveAccessPolicyForClient($rawAccessPolicy, $pubReqUser, $settings);
        $isMacClient = !empty($effectiveAccessPolicy['clientIsMacOS']);
        $isResellerExtExempt = !empty($effectiveAccessPolicy['resellerExtensionAllowed']);
        $sigHash = substr(md5(json_encode([$rev, $mobResolved, $deskResolved, $flowExt, $extRange['min'], $extRange['max'], !empty($rawAccessPolicy['disableAllExtensions']), !empty($rawAccessPolicy['allowMacExtensions']), $isMacClient, $isResellerExtExempt])), 0, 12);
        $etag = "W/\"pubset-{$rev}-{$sigHash}\"";
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Vary: User-Agent, Sec-CH-UA-Platform');
        header("ETag: $etag");
        if (Http::header('if-none-match') === $etag) {
            http_response_code(304);
            exit;
        }
        Http::json([
            'success' => true,
            'brandName' => $settings['brandName'] ?? $defaults['brandName'],
            'supportEmail' => $settings['supportEmail'] ?? $defaults['supportEmail'],
            'whatsappChannel' => $settings['whatsappChannel'] ?? $defaults['whatsappChannel'],
            'whatsappPhone' => $settings['whatsappPhone'] ?? $defaults['whatsappPhone'],
            'allowPublicRegistration' => ($settings['allowPublicRegistration'] ?? true) !== false,
            'allowTrialExtensionAccess' => false,
            'broadcast' => !empty($settings['broadcast']['enabled']) ? $settings['broadcast'] : null,
            'windowsApp' => $settings['windowsApp'] ?? $defaults['windowsApp'],
            'plans' => $settings['plans'] ?? $defaults['plans'],
            'planDurations' => Helpers::getPlanDurations($settings),
            'demoConfig' => Helpers::getDemoConfig($settings),
            'mobileApp' => $mobResolved,
            'desktopApp' => $deskResolved,
            'toolsVisibility' => [
                'chatgpt' => false,
                'supergrok' => false,
                'metaAi' => false,
                'museAi' => false,
                'googleFlow' => true,
                'nanoBananaPro' => false,
                'surfshark' => false,
                'whiskStudio' => false,
                'geminiLive' => false,
                'openart' => false,
                'promptLibrary' => false,
                'pakTts' => false,
            ],
            'extensions' => ['flow' => $flowExt],
            // Expose minExtVersion as latestExtVersion so legacy v1.8/v1.9 extensions keep working when v2.1 ZIP is published
            'latestExtVersion' => $extRange['min'],
            'minExtVersion' => $extRange['min'],
            'maxExtVersion' => $extRange['max'],
            'accessPolicy' => $effectiveAccessPolicy,
            'serverShuffle' => array_diff_key(
                array_merge($defaults['serverShuffle'], is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []),
                ['equalAssignments' => true, 'equalSummary' => true]
            ),
            'maintenance' => $settings['maintenance'] ?? $defaults['maintenance'],
        ]);
    }

    private static function adminGetControlsConfig(): void
    {
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings();
        $slots = Db::readSlotsByMode('google_flow');
        $slotSummary = array_map(static fn(array $s): array => [
            'slotNumber' => (int)$s['slotNumber'],
            'name' => (string)($s['name'] ?? ("Server " . $s['slotNumber'])),
            'status' => (string)($s['status'] ?? 'EMPTY'),
            'cookieCount' => (int)($s['cookieCount'] ?? count($s['cookies'] ?? [])),
        ], $slots);

        $extSrcDir = dirname(__DIR__, 2) . '/extension-src';
        $shuffleCfg = array_merge($defaults['serverShuffle'], is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []);
        $now = time();
        $intervalSec = max(5, min(43200, (int)($shuffleCfg['intervalMinutes'] ?? 60))) * 60;
        $anchor = (int)($shuffleCfg['shuffleAnchorTs'] ?? 0);
        if ($anchor > 0 && $anchor <= $now + 60) {
            $bucket = (int)floor(max(0, $now - $anchor) / $intervalSec);
            $nextShuffleTs = $anchor + (($bucket + 1) * $intervalSec);
        } else {
            $bucket = (int)floor($now / $intervalSec);
            $nextShuffleTs = ($bucket + 1) * $intervalSec;
        }
        $shuffleCfg['serverTime'] = $now;
        $shuffleCfg['nextShuffleTs'] = $nextShuffleTs;
        $shuffleCfg['remainingSeconds'] = max(0, $nextShuffleTs - $now);
        $shuffleCfg['nextShuffleAt'] = gmdate('Y-m-d\TH:i:s', $nextShuffleTs) . '.000Z';
        unset($shuffleCfg['equalAssignments']);

        $extRange = Helpers::getAllowedExtVersionRange($settings);
        Http::json([
            'success' => true,
            'extensionSourceReady' => is_dir($extSrcDir) && is_file($extSrcDir . '/manifest.json'),
            'webStoreSourceReady' => is_dir(dirname(__DIR__, 2) . '/extension-webstore') && is_file(dirname(__DIR__, 2) . '/extension-webstore/manifest.json'),
            'extension' => $settings['extensions']['flow'] ?? ($defaults['extensions']['flow'] ?? []),
            'minExtVersion' => $extRange['min'],
            'maxExtVersion' => trim((string)($settings['maxExtVersion'] ?? '')),
            'effectiveMaxExtVersion' => $extRange['max'],
            'accessPolicy' => array_merge($defaults['accessPolicy'], is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []),
            'serverShuffle' => $shuffleCfg,
            'platformSlotRouting' => array_merge($defaults['platformSlotRouting'], is_array($settings['platformSlotRouting'] ?? null) ? $settings['platformSlotRouting'] : []),
            'smtp' => (static function () use ($defaults, $settings): array {
                $sc = array_merge($defaults['smtp'], is_array($settings['smtp'] ?? null) ? $settings['smtp'] : []);
                $hasPass = trim((string)($sc['pass'] ?? '')) !== '';
                $sc['pass'] = '';
                $sc['hasPass'] = $hasPass;
                return $sc;
            })(),
            'dbMaintenance' => array_merge($defaults['dbMaintenance'], is_array($settings['dbMaintenance'] ?? null) ? $settings['dbMaintenance'] : []),
            'messageTemplate' => (string)($settings['welcomeMessageTemplate'] ?? $defaults['welcomeMessageTemplate']),
            'resellerMessageTemplate' => (string)($settings['resellerWelcomeTemplate'] ?? $defaults['resellerWelcomeTemplate']),
            'slots' => $slotSummary,
        ]);
    }

    private static function adminUpdateAccessPolicy(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['accessPolicy'];
        $cur = array_merge($defaults, is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []);
        $rawGuard = strtolower(trim((string)($body['multiSlotScrapeGuard'] ?? ($cur['multiSlotScrapeGuard'] ?? 'alert'))));
        if (!in_array($rawGuard, ['off', 'alert', 'throttle'], true)) {
            $rawGuard = 'alert';
        }
        $rawAvatarMode = strtolower(trim((string)($body['profileAvatarMode'] ?? ($cur['profileAvatarMode'] ?? 'pakflow'))));
        if (!in_array($rawAvatarMode, ['pakflow', 'google'], true)) {
            $rawAvatarMode = 'pakflow';
        }
        $next = [
            'requirePortalOpen' => array_key_exists('requirePortalOpen', $body) ? (bool)$body['requirePortalOpen'] : (bool)$cur['requirePortalOpen'],
            'blockOnLogout' => array_key_exists('blockOnLogout', $body) ? (bool)$body['blockOnLogout'] : (bool)$cur['blockOnLogout'],
            'blockOnExpired' => array_key_exists('blockOnExpired', $body) ? (bool)$body['blockOnExpired'] : (bool)$cur['blockOnExpired'],
            'portalGraceSeconds' => array_key_exists('portalGraceSeconds', $body) ? max(5, min(120, (int)$body['portalGraceSeconds'])) : (int)$cur['portalGraceSeconds'],
            'strictBearerCookieAuth' => array_key_exists('strictBearerCookieAuth', $body) ? (bool)$body['strictBearerCookieAuth'] : (bool)($cur['strictBearerCookieAuth'] ?? true),
            'singleSlotInlineCookies' => array_key_exists('singleSlotInlineCookies', $body) ? (bool)$body['singleSlotInlineCookies'] : (bool)($cur['singleSlotInlineCookies'] ?? true),
            'blockBlankExtVersion' => array_key_exists('blockBlankExtVersion', $body) ? (bool)$body['blockBlankExtVersion'] : (bool)($cur['blockBlankExtVersion'] ?? false),
            'enforceOfficialExtIds' => array_key_exists('enforceOfficialExtIds', $body) ? (bool)$body['enforceOfficialExtIds'] : (bool)($cur['enforceOfficialExtIds'] ?? false),
            'autoSuspendModders' => array_key_exists('autoSuspendModders', $body) ? (bool)$body['autoSuspendModders'] : (bool)($cur['autoSuspendModders'] ?? false),
            'allowedExtensionIds' => array_key_exists('allowedExtensionIds', $body)
                ? (is_array($body['allowedExtensionIds'])
                    ? trim(substr(implode(',', array_map('strval', $body['allowedExtensionIds'])), 0, 500))
                    : trim(substr((string)$body['allowedExtensionIds'], 0, 500)))
                : (is_array($cur['allowedExtensionIds'] ?? null)
                    ? implode(',', $cur['allowedExtensionIds'])
                    : trim((string)($cur['allowedExtensionIds'] ?? ''))),
            'softUpdateBannerEnabled' => array_key_exists('softUpdateBannerEnabled', $body) ? (bool)$body['softUpdateBannerEnabled'] : (bool)($cur['softUpdateBannerEnabled'] ?? false),
            'softUpdateBannerVersion' => array_key_exists('softUpdateBannerVersion', $body)
                ? ltrim(trim(substr((string)$body['softUpdateBannerVersion'], 0, 20)), 'vV')
                : ltrim(trim((string)($cur['softUpdateBannerVersion'] ?? '2.0')), 'vV'),
            'softUpdateBannerUrl' => array_key_exists('softUpdateBannerUrl', $body)
                ? trim(substr((string)$body['softUpdateBannerUrl'], 0, 260))
                : trim((string)($cur['softUpdateBannerUrl'] ?? '/downloads/latest')),
            'enforceNewExtProto' => array_key_exists('enforceNewExtProto', $body) ? (bool)$body['enforceNewExtProto'] : (bool)($cur['enforceNewExtProto'] ?? false),
            'disableAllExtensions' => array_key_exists('disableAllExtensions', $body) ? (bool)$body['disableAllExtensions'] : (bool)($cur['disableAllExtensions'] ?? false),
            'allowMacExtensions' => array_key_exists('allowMacExtensions', $body) ? (bool)$body['allowMacExtensions'] : (bool)($cur['allowMacExtensions'] ?? false),
            'disableAllExtensionsMessage' => array_key_exists('disableAllExtensionsMessage', $body)
                ? trim(substr((string)$body['disableAllExtensionsMessage'], 0, 260))
                : trim((string)($cur['disableAllExtensionsMessage'] ?? 'Dear User, our Chrome Extension is currently under maintenance to serve you better. We kindly request you to download and use the PakFlow Desktop App or Mobile App from your User Panel for a smoother experience. Thank you for your patience!')),
            'multiSlotScrapeGuard' => $rawGuard,
            'maxSlotsPerHour' => array_key_exists('maxSlotsPerHour', $body) ? max(2, min(Db::MAX_SLOT_NUMBER, (int)$body['maxSlotsPerHour'])) : (int)($cur['maxSlotsPerHour'] ?? 4),
            'maxCookieFetchesPerHour' => array_key_exists('maxCookieFetchesPerHour', $body) ? max(60, min(500, (int)$body['maxCookieFetchesPerHour'])) : (int)($cur['maxCookieFetchesPerHour'] ?? 180),
            'profileAvatarMode' => $rawAvatarMode,
            'updatedAt' => Db::isoNow(),
        ];
        $settings['accessPolicy'] = $next;
        Db::writeSettings($settings);
        Http::json(['success' => true, 'message' => 'Flow access lock & cookie security policy updated!', 'accessPolicy' => $next]);
    }

    private static function adminUpdateServerShuffle(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['serverShuffle'];
        $cur = array_merge($defaults, is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []);
        $pool = $cur['poolSlots'] ?? [];
        if (array_key_exists('poolSlots', $body) && is_array($body['poolSlots'])) {
            $pool = array_values(array_unique(array_filter(
                array_map('intval', $body['poolSlots']),
                static fn(int $n): bool => $n >= 1 && $n <= Db::MAX_SLOT_NUMBER
            )));
            sort($pool);
        }
        $now = time();
        $nextEnabled = array_key_exists('enabled', $body) ? (bool)$body['enabled'] : (bool)$cur['enabled'];
        $nextInterval = array_key_exists('intervalMinutes', $body) ? max(5, min(43200, (int)$body['intervalMinutes'])) : (int)$cur['intervalMinutes'];
        $prevAnchor = (int)($cur['shuffleAnchorTs'] ?? 0);
        $resetAnchor = $prevAnchor <= 0
            || ($nextEnabled !== (bool)($cur['enabled'] ?? false))
            || ($nextInterval !== (int)($cur['intervalMinutes'] ?? 60))
            || !empty($body['resetTimer']);
        $anchor = $resetAnchor ? $now : $prevAnchor;
        $intervalSec = $nextInterval * 60;
        $bucket = (int)floor(max(0, $now - $anchor) / $intervalSec);
        $nextShuffleTs = $anchor + (($bucket + 1) * $intervalSec);

        $clearEqual = !empty($body['clearEqualMode']) || $nextEnabled;
        $next = [
            'enabled' => $nextEnabled,
            'intervalMinutes' => $nextInterval,
            'shuffleEpoch' => max(1, (int)($cur['shuffleEpoch'] ?? 1)),
            'shuffleAnchorTs' => $anchor,
            'defaultSlot' => array_key_exists('defaultSlot', $body) ? max(1, min(Db::MAX_SLOT_NUMBER, (int)$body['defaultSlot'])) : (int)($cur['defaultSlot'] ?? 1),
            'poolSlots' => $pool,
            'lastShuffledAt' => $cur['lastShuffledAt'] ?? null,
            'equalMode' => $clearEqual ? false : !empty($cur['equalMode']),
            'equalAssignments' => $clearEqual ? [] : (is_array($cur['equalAssignments'] ?? null) ? $cur['equalAssignments'] : []),
            'equalSummary' => $clearEqual ? [] : (is_array($cur['equalSummary'] ?? null) ? $cur['equalSummary'] : []),
            'equalAssignedAt' => $clearEqual ? null : ($cur['equalAssignedAt'] ?? null),
            'updatedAt' => Db::isoNow(),
        ];
        $settings['serverShuffle'] = $next;
        Db::writeSettings($settings);
        $next['serverTime'] = $now;
        $next['nextShuffleTs'] = $nextShuffleTs;
        $next['remainingSeconds'] = max(0, $nextShuffleTs - $now);
        $next['nextShuffleAt'] = gmdate('Y-m-d\TH:i:s', $nextShuffleTs) . '.000Z';
        Http::json(['success' => true, 'message' => 'Session shuffle & default settings saved!', 'serverShuffle' => $next]);
    }

    private static function adminUpdatePlatformSlots(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['platformSlotRouting'];
        $cur = array_merge($defaults, is_array($settings['platformSlotRouting'] ?? null) ? $settings['platformSlotRouting'] : []);

        $validFlowSlots = [];
        $activeFlowMap = [];
        foreach (Db::readSlotsMetaByMode('google_flow') as $s) {
            $n = (int)($s['slotNumber'] ?? 0);
            if ($n >= 1 && $n <= Db::MAX_SLOT_NUMBER) {
                $validFlowSlots[$n] = true;
                if (($s['status'] ?? '') === 'ACTIVE' && (int)($s['cookieCount'] ?? 0) > 0) {
                    $activeFlowMap[$n] = true;
                }
            }
        }
        $filterValid = static function ($raw) use ($validFlowSlots): array {
            $nums = Helpers::normalizePlatformSlotNumbers($raw);
            return array_values(array_filter($nums, static fn(int $n): bool => isset($validFlowSlots[$n])));
        };

        $enabled = array_key_exists('enabled', $body) ? (bool)$body['enabled'] : !empty($cur['enabled']);
        $macSlots = array_key_exists('macSlots', $body) ? $filterValid($body['macSlots']) : $filterValid($cur['macSlots'] ?? []);
        $winExtSlots = array_key_exists('winExtSlots', $body) ? $filterValid($body['winExtSlots']) : $filterValid($cur['winExtSlots'] ?? []);
        $desktopSlots = array_key_exists('desktopSlots', $body) ? $filterValid($body['desktopSlots']) : $filterValid($cur['desktopSlots'] ?? []);
        $mobileSlots = array_key_exists('mobileSlots', $body) ? $filterValid($body['mobileSlots']) : $filterValid($cur['mobileSlots'] ?? []);
        $clampCap = static function ($v): int {
            $n = (int)$v;
            return ($n >= 1 && $n <= 50) ? $n : 0;
        };
        $macPerUserCount = array_key_exists('macPerUserCount', $body) ? $clampCap($body['macPerUserCount']) : $clampCap($cur['macPerUserCount'] ?? 0);
        $winExtPerUserCount = array_key_exists('winExtPerUserCount', $body) ? $clampCap($body['winExtPerUserCount']) : $clampCap($cur['winExtPerUserCount'] ?? 0);
        $desktopPerUserCount = array_key_exists('desktopPerUserCount', $body) ? $clampCap($body['desktopPerUserCount']) : $clampCap($cur['desktopPerUserCount'] ?? 0);
        $mobilePerUserCount = array_key_exists('mobilePerUserCount', $body) ? $clampCap($body['mobilePerUserCount']) : $clampCap($cur['mobilePerUserCount'] ?? 0);
        $rawPerUser = array_key_exists('perUserSlotCount', $body) ? (int)$body['perUserSlotCount'] : (int)($cur['perUserSlotCount'] ?? 0);
        $perUserSlotCount = ($rawPerUser >= 1 && $rawPerUser <= 50) ? $rawPerUser : 0;
        $perUserSlotEpoch = max(1, (int)($cur['perUserSlotEpoch'] ?? 1));
        if (!empty($body['reshufflePerUser'])) {
            $perUserSlotEpoch++;
            // Advance global shuffleEpoch in lockstep so /api/slots/version and /api/slots match cleanly
            // and trigger a single clean switch on open Desktop/Extension clients without a 45s loop.
            $shDef = Db::defaultSettings()['serverShuffle'];
            $shCur = array_merge($shDef, is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []);
            $shCur['shuffleEpoch'] = max(1, (int)($shCur['shuffleEpoch'] ?? 1)) + 1;
            $shCur['lastShuffledAt'] = Db::isoNow();
            $settings['serverShuffle'] = $shCur;
        }

        $next = [
            'enabled' => $enabled,
            'macSlots' => $macSlots,
            'winExtSlots' => $winExtSlots,
            'desktopSlots' => $desktopSlots,
            'mobileSlots' => $mobileSlots,
            'macPerUserCount' => $macPerUserCount,
            'winExtPerUserCount' => $winExtPerUserCount,
            'desktopPerUserCount' => $desktopPerUserCount,
            'mobilePerUserCount' => $mobilePerUserCount,
            'resellerSlots' => is_array($cur['resellerSlots'] ?? null) ? $cur['resellerSlots'] : [],
            'resellerPerUserCount' => is_array($cur['resellerPerUserCount'] ?? null) ? $cur['resellerPerUserCount'] : [],
            'resellerExtBypass' => is_array($cur['resellerExtBypass'] ?? null) ? $cur['resellerExtBypass'] : [],
            'perUserSlotCount' => $perUserSlotCount,
            'perUserSlotEpoch' => $perUserSlotEpoch,
            'updatedAt' => Db::isoNow(),
        ];
        $settings['platformSlotRouting'] = $next;
        Db::writeSettings($settings);

        $emptyWarnings = [];
        foreach (['Mac' => $macSlots, 'Win Ext' => $winExtSlots, 'Desktop' => $desktopSlots, 'Mobile' => $mobileSlots] as $label => $list) {
            if (!empty($list)) {
                $hasActive = false;
                foreach ($list as $sn) {
                    if (isset($activeFlowMap[$sn])) {
                        $hasActive = true;
                        break;
                    }
                }
                if (!$hasActive) {
                    $emptyWarnings[] = "$label has no ACTIVE cookies uploaded yet";
                }
            }
        }
        $perUserTag = $perUserSlotCount > 0 ? (" · Per-User Cap: {$perUserSlotCount} random equal server(s) (Seed #{$perUserSlotEpoch})") : '';
        if (!empty($body['reshufflePerUser'])) {
            $msg = "All users re-randomized to a fresh balanced set of {$perUserSlotCount} server(s) (Seed #{$perUserSlotEpoch})!";
        } elseif ($enabled) {
            $msg = 'Platform slot routing saved & live! Mac: ' . (empty($macSlots) ? 'All' : ('#' . implode(',#', $macSlots)))
                . ' · Win Ext: ' . (empty($winExtSlots) ? 'All' : ('#' . implode(',#', $winExtSlots)))
                . ' · Desktop: ' . (empty($desktopSlots) ? 'All' : ('#' . implode(',#', $desktopSlots)))
                . ' · Mobile: ' . (empty($mobileSlots) ? 'All' : ('#' . implode(',#', $mobileSlots)))
                . $perUserTag;
        } else {
            $msg = 'Settings saved' . ($perUserSlotCount > 0 ? (' — Per-User Cap ACTIVE: ' . $perUserSlotCount . ' random equal server(s) per user!') : ' (Platform Routing OFF, Per-User Cap OFF).');
        }
        if ($enabled && !empty($emptyWarnings)) {
            $msg .= ' Note: ' . implode('; ', $emptyWarnings) . '.';
        }
        Http::json([
            'success' => true,
            'message' => $msg,
            'platformSlotRouting' => $next,
        ]);
    }

    private static function adminUpdateSmtp(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['smtp'];
        $cur = array_merge($defaults, is_array($settings['smtp'] ?? null) ? $settings['smtp'] : []);

        $enabled = array_key_exists('enabled', $body) ? (bool)$body['enabled'] : !empty($cur['enabled']);
        $host = array_key_exists('host', $body) ? trim((string)$body['host']) : (string)($cur['host'] ?? '');
        $port = array_key_exists('port', $body) ? max(1, min(65535, (int)$body['port'])) : (int)($cur['port'] ?? 465);
        $user = array_key_exists('user', $body) ? trim((string)$body['user']) : (string)($cur['user'] ?? '');
        $inPass = array_key_exists('pass', $body) ? (string)$body['pass'] : '';
        $pass = ($inPass !== '') ? $inPass : (string)($cur['pass'] ?? '');
        $fromEmail = array_key_exists('fromEmail', $body) ? trim((string)$body['fromEmail']) : (string)($cur['fromEmail'] ?? '');
        $fromName = array_key_exists('fromName', $body) ? trim((string)$body['fromName']) : (string)($cur['fromName'] ?? 'PakFlow Support');
        if ($fromEmail === '' && filter_var($user, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $user;
        }
        if ($enabled && ($host === '' || $user === '')) {
            Http::json(['success' => false, 'message' => 'SMTP Host and SMTP Username are required when custom SMTP is enabled.'], 400);
        }

        $next = [
            'enabled' => $enabled,
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'fromEmail' => $fromEmail,
            'fromName' => $fromName !== '' ? $fromName : 'PakFlow Support',
            'updatedAt' => Db::isoNow(),
        ];
        $settings['smtp'] = $next;
        Db::writeSettings($settings);

        $out = $next;
        $out['hasPass'] = trim($pass) !== '';
        $out['pass'] = '';
        Http::json([
            'success' => true,
            'message' => $enabled ? "Custom SMTP saved & active ({$host}:{$port})!" : 'SMTP settings saved (using server .env / default).',
            'smtp' => $out,
        ]);
    }

    private static function adminTestSmtp(): void
    {
        $body = Http::body();
        $toEmail = trim((string)($body['toEmail'] ?? ''));
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            Http::json(['success' => false, 'message' => 'Please enter a valid recipient email address for the test.'], 400);
        }
        $override = null;
        if (!empty($body['host']) && !empty($body['user'])) {
            $override = [
                'host' => trim((string)$body['host']),
                'port' => max(1, min(65535, (int)($body['port'] ?? 465))),
                'user' => trim((string)$body['user']),
                'fromEmail' => trim((string)($body['fromEmail'] ?? '')),
                'fromName' => trim((string)($body['fromName'] ?? 'PakFlow Support')),
            ];
            if (!empty($body['pass'])) {
                $override['pass'] = (string)$body['pass'];
            } else {
                $st = Db::readSettings();
                if (!empty($st['smtp']['pass'])) {
                    $override['pass'] = (string)$st['smtp']['pass'];
                }
            }
        }
        $testCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $html = '<div style="font-family:Inter,Arial,sans-serif;padding:20px;background:#f8fafc;border-radius:12px;">'
            . '<h2 style="margin:0 0 8px;color:#4c1d95;">PakFlow SMTP Test Successful!</h2>'
            . '<p style="margin:0 0 12px;color:#334155;">Your signup OTP &amp; password reset emails are working properly.</p>'
            . '<div style="display:inline-block;padding:12px 22px;background:#ede9fe;border-radius:10px;font-size:24px;font-weight:800;letter-spacing:4px;color:#5b21b6;">' . $testCode . '</div>'
            . '<p style="margin:12px 0 0;font-size:12px;color:#64748b;">Sent at ' . gmdate('Y-m-d H:i:s') . ' UTC</p>'
            . '</div>';
        $ok = \App\Mailer::send($toEmail, "PakFlow SMTP Test OTP: {$testCode}", $html, $override);
        if (!$ok) {
            Http::json([
                'success' => false,
                'message' => 'SMTP Test Failed: ' . (\App\Mailer::lastError() ?: 'Could not connect or authenticate with SMTP server.'),
            ], 502);
        }
        Http::json([
            'success' => true,
            'message' => "Test OTP email ({$testCode}) sent successfully to {$toEmail}! Check Inbox/Spam.",
        ]);
    }

    private static function adminAssignServersEqually(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['serverShuffle'];
        $cur = array_merge($defaults, is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []);
        $slots = Db::readSlots();

        // Build eligible ACTIVE Google Flow servers (with >= 3 cookies, fallback > 0)
        $slotNames = [];
        $activeNums = [];
        foreach ($slots as $s) {
            $num = (int)($s['slotNumber'] ?? 0);
            $cnt = (int)($s['cookieCount'] ?? count($s['cookies'] ?? []));
            $slotNames[$num] = (string)($s['name'] ?? ("Server {$num}"));
            if ($num >= 1 && $num <= Db::MAX_SLOT_NUMBER && !Db::isNanoSlot($s) && ($s['status'] ?? '') === 'ACTIVE' && $cnt >= 3) {
                $activeNums[] = $num;
            }
        }
        if (empty($activeNums)) {
            foreach ($slots as $s) {
                $num = (int)($s['slotNumber'] ?? 0);
                $cnt = (int)($s['cookieCount'] ?? count($s['cookies'] ?? []));
                if ($num >= 1 && $num <= Db::MAX_SLOT_NUMBER && !Db::isNanoSlot($s) && ($s['status'] ?? '') === 'ACTIVE' && $cnt > 0) {
                    $activeNums[] = $num;
                }
            }
        }
        sort($activeNums);

        $hasExplicitRequest = isset($body['poolSlots']) && is_array($body['poolSlots']) && !empty($body['poolSlots']);
        $requestedPool = $hasExplicitRequest
            ? array_values(array_unique(array_filter(array_map('intval', $body['poolSlots']), static fn(int $n): bool => $n >= 1 && $n <= Db::MAX_SLOT_NUMBER)))
            : (is_array($cur['poolSlots'] ?? null) ? array_values(array_unique(array_filter(array_map('intval', $cur['poolSlots']), static fn(int $n): bool => $n >= 1 && $n <= Db::MAX_SLOT_NUMBER))) : []);
        $pool = !empty($requestedPool) ? array_values(array_intersect($requestedPool, $activeNums)) : $activeNums;
        if ($hasExplicitRequest && empty($pool)) {
            Http::json(['success' => false, 'message' => 'None of the selected servers are ACTIVE with cookies. Please select at least 1 active server.'], 400);
        }
        if (empty($pool)) {
            $pool = $activeNums;
        }
        if (empty($pool)) {
            Http::json(['success' => false, 'message' => 'No ACTIVE Google Flow servers with cookies found. Activate at least 1 server first.'], 400);
        }

        // User scope & plan filters (Live Online Now / Active Plan / Active 24h / All Users)
        $userFilter = strtolower(trim((string)($body['userFilter'] ?? 'all')));
        if (!in_array($userFilter, ['live_now', 'active_plan', 'active_24h', 'all'], true)) {
            $userFilter = 'all';
        }
        $planFilter = strtolower(trim((string)($body['planFilter'] ?? 'all')));
        if (!in_array($planFilter, ['all', 'paid', 'pro', 'max', 'ultra', 'demo'], true)) {
            $planFilter = 'all';
        }
        $mergeExisting = array_key_exists('mergeExisting', $body)
            ? !empty($body['mergeExisting'])
            : ($userFilter !== 'all' || $planFilter !== 'all');

        $liveUserIdSet = null;
        if ($userFilter === 'live_now' || $userFilter === 'active_24h') {
            $windowSec = $userFilter === 'live_now' ? 600 : 86400; // 10 min for Live Online, 24h for Active Today
            $actRows = Helpers::readLiveActivityRows(time() - $windowSec);
            $liveUserIdSet = [];
            foreach ($actRows as $r) {
                $rid = (int)($r['user_id'] ?? 0);
                if ($rid > 0) {
                    $liveUserIdSet[(string)$rid] = true;
                }
            }
        }

        // Fetch eligible users and distribute strictly round-robin across selected servers (diff <= 1)
        $users = Db::readUsers();
        usort($users, static fn(array $a, array $b): int => (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0));
        $poolCount = count($pool);
        $assignments = ($mergeExisting && is_array($cur['equalAssignments'] ?? null)) ? $cur['equalAssignments'] : [];
        $countsBySlot = array_fill_keys($pool, 0);
        $idx = 0;
        foreach ($users as $u) {
            if (($u['role'] ?? '') === 'admin') {
                continue;
            }
            $uid = (string)($u['id'] ?? '');
            if ($uid === '') {
                continue;
            }
            if ($liveUserIdSet !== null && !isset($liveUserIdSet[$uid])) {
                continue;
            }
            $stLower = strtolower(trim((string)($u['status'] ?? '')));
            if ($userFilter === 'active_plan') {
                if (in_array($stLower, ['suspended', 'expired', 'pending', 'rejected'], true) || Helpers::isUserPlanExpired($u)) {
                    continue;
                }
            }
            $uPlan = strtolower(trim((string)($u['plan'] ?? '')));
            $isDemo = Helpers::isDemoUser($u);
            if ($planFilter === 'paid' && $isDemo) {
                continue;
            }
            if ($planFilter === 'demo' && !$isDemo) {
                continue;
            }
            if (in_array($planFilter, ['pro', 'max', 'ultra'], true) && $uPlan !== $planFilter) {
                continue;
            }
            $assignedSlot = $pool[$idx % $poolCount];
            $assignments[$uid] = $assignedSlot;
            $countsBySlot[$assignedSlot] = ($countsBySlot[$assignedSlot] ?? 0) + 1;
            $idx++;
        }

        if ($idx === 0) {
            Http::json(['success' => false, 'message' => 'No matching users found for the selected filter. Try broadening the user/plan filter.'], 400);
        }

        $summary = [];
        foreach ($pool as $sn) {
            $summary[] = [
                'slotNumber' => $sn,
                'name' => $slotNames[$sn] ?? ("Server {$sn}"),
                'count' => (int)($countsBySlot[$sn] ?? 0),
            ];
        }

        $filterLabels = [
            'live_now' => 'Live Online Now',
            'active_plan' => 'Active Plan Users',
            'active_24h' => 'Active Today (24h)',
            'all' => 'All Users',
        ];
        $filterLabel = $filterLabels[$userFilter] ?? 'All Users';
        if ($planFilter !== 'all') {
            $filterLabel .= ' · ' . strtoupper($planFilter);
        }

        $now = time();
        $nowIso = Db::isoNow();
        $cur['enabled'] = false; // Static equal default (no automatic timer kicks unless Admin turns Timer ON)
        $cur['equalMode'] = true;
        $cur['equalAssignments'] = $assignments;
        $cur['equalSummary'] = $summary;
        $cur['equalFilter'] = $userFilter;
        $cur['equalPlanFilter'] = $planFilter;
        $cur['equalFilterLabel'] = $filterLabel;
        $cur['equalAssignedAt'] = $nowIso;
        $cur['poolSlots'] = $pool;
        $cur['defaultSlot'] = $pool[0];
        $cur['shuffleEpoch'] = max(1, (int)($cur['shuffleEpoch'] ?? 1)) + 1;
        $cur['lastShuffledAt'] = $nowIso;
        $cur['updatedAt'] = $nowIso;
        $settings['serverShuffle'] = $cur;
        Db::writeSettings($settings);

        $perAvg = $poolCount > 0 ? round($idx / $poolCount, 1) : 0;
        Http::json([
            'success' => true,
            'message' => "Assigned {$idx} ({$filterLabel}) users equally across {$poolCount} selected servers (~{$perAvg}/server)!",
            'totalUsers' => $idx,
            'serverCount' => $poolCount,
            'filterLabel' => $filterLabel,
            'perServer' => $summary,
            'serverShuffle' => array_merge($cur, ['equalAssignments' => []]),
        ]);
    }

    private static function adminReshuffleNow(): void
    {
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['serverShuffle'];
        $cur = array_merge($defaults, is_array($settings['serverShuffle'] ?? null) ? $settings['serverShuffle'] : []);
        $now = time();
        $intervalMin = max(5, min(43200, (int)($cur['intervalMinutes'] ?? 60)));
        $nextShuffleTs = $now + ($intervalMin * 60);

        $cur['enabled'] = true;
        $cur['shuffleEpoch'] = max(1, (int)($cur['shuffleEpoch'] ?? 1)) + 1;
        $cur['shuffleAnchorTs'] = $now;
        $cur['lastShuffledAt'] = Db::isoNow();
        $cur['updatedAt'] = Db::isoNow();
        $settings['serverShuffle'] = $cur;
        Db::writeSettings($settings);

        $cur['serverTime'] = $now;
        $cur['nextShuffleTs'] = $nextShuffleTs;
        $cur['remainingSeconds'] = max(0, $nextShuffleTs - $now);
        $cur['nextShuffleAt'] = gmdate('Y-m-d\TH:i:s', $nextShuffleTs) . '.000Z';
        Http::json([
            'success' => true,
            'message' => 'All user sessions reshuffled immediately (Epoch #' . $cur['shuffleEpoch'] . ')!',
            'serverShuffle' => $cur,
        ]);
    }

    /**
     * Builds PakFlow_v{rawVer}.zip cleanly from extension-src/ into dist/downloads & public/downloads.
     * Used both by Admin Regenerate and by index.php auto-heal if a deployed/regenerated ZIP is missing on disk.
     */
    public static function buildExtensionZipToDisk(string $rawVer, string $portalUrl = ''): ?array
    {
        if (!class_exists(\ZipArchive::class)) {
            return null;
        }
        $rawVer = ltrim(trim($rawVer), 'vV');
        if ($rawVer === '' || !preg_match('/^\d+(?:\.\d+){0,3}$/', $rawVer)) {
            return null;
        }
        $portalUrl = trim($portalUrl) !== '' ? rtrim(trim($portalUrl), '/') : '';
        if ($portalUrl !== '' && !preg_match('#^https?://#i', $portalUrl)) {
            $portalUrl = 'https://' . $portalUrl;
        }

        $root = dirname(__DIR__, 2);
        $extSrcDir = $root . '/extension-src';
        if (!is_dir($extSrcDir) || !is_file($extSrcDir . '/manifest.json')) {
            return null;
        }

        $targetName = "PakFlow_v{$rawVer}.zip";
        $distDestDir = $root . '/dist/downloads';
        $publicDestDir = $root . '/public/downloads';
        if (!is_dir($distDestDir)) @mkdir($distDestDir, 0775, true);
        if (!is_dir($publicDestDir)) @mkdir($publicDestDir, 0775, true);

        $tmpZip = $distDestDir . '/' . $targetName . '.tmp.' . bin2hex(random_bytes(4));
        $za = new \ZipArchive();
        if ($za->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $shortVer = preg_match('/^(\d+\.\d+)/', $rawVer, $vm) ? $vm[1] : $rawVer;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($extSrcDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        $baseLen = strlen(rtrim($extSrcDir, "/\\")) + 1;

        foreach ($it as $item) {
            if ($item->isDir()) {
                continue;
            }
            $fullPath = $item->getPathname();
            $rel = str_replace('\\', '/', substr($fullPath, $baseLen));
            if ($rel === 'manifest.json') {
                $man = json_decode((string)file_get_contents($fullPath), true);
                if (is_array($man)) {
                    $man['version'] = $rawVer;
                    $man['version_name'] = 'v' . $rawVer;
                    $isLocalPat = static fn($p): bool => preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#i', (string)$p) === 1;
                    if (!empty($man['host_permissions']) && is_array($man['host_permissions'])) {
                        $man['host_permissions'] = array_values(array_filter($man['host_permissions'], static fn($p) => !$isLocalPat($p)));
                    }
                    if (!empty($man['content_scripts']) && is_array($man['content_scripts'])) {
                        foreach ($man['content_scripts'] as $csIdx => $cs) {
                            if (!empty($cs['matches']) && is_array($cs['matches'])) {
                                $man['content_scripts'][$csIdx]['matches'] = array_values(array_filter($cs['matches'], static fn($p) => !$isLocalPat($p)));
                            }
                        }
                    }
                    $content = json_encode($man, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
                    $za->addFromString($rel, $content);
                } else {
                    $za->addFile($fullPath, $rel);
                }
            } elseif ($rel === 'popup.html') {
                $txt = (string)file_get_contents($fullPath);
                $txt = preg_replace('/(<span\s+class="top-version">)v?[^<]+(<\/span>)/i', '${1}v' . $rawVer . '${2}', $txt) ?? $txt;
                if ($portalUrl !== '' && preg_match('#^https?://#i', $portalUrl)) {
                    $txt = str_replace('https://flowbypak.com', $portalUrl, $txt);
                }
                $za->addFromString($rel, $txt);
            } elseif ($rel === 'ctp-background.js' || $rel === 'background.js' || $rel === 'popup-custom.js') {
                $txt = (string)file_get_contents($fullPath);
                $txt = preg_replace('/("X-PakFlow-Extension-Version"\s*:\s*")[^"]+(")/', '${1}' . $shortVer . '${2}', $txt) ?? $txt;
                $txt = preg_replace('/([?&]ext_v=)\d+(?:\.\d+)?/', '${1}' . $shortVer, $txt) ?? $txt;
                if ($portalUrl !== '' && preg_match('#^https?://#i', $portalUrl)) {
                    $txt = str_replace('"https://flowbypak.com"', '"' . $portalUrl . '"', $txt);
                }
                $za->addFromString($rel, $txt);
            } else {
                $za->addFile($fullPath, $rel);
            }
            $za->setExternalAttributesName($rel, \ZipArchive::OPSYS_UNIX, 0100644 << 16);
        }
        $za->close();

        clearstatcache(true, $tmpZip);
        $len = @filesize($tmpZip) ?: 0;
        if ($len < 50000) {
            @unlink($tmpZip);
            return null;
        }

        $finalDist = $distDestDir . '/' . $targetName;
        if (!@rename($tmpZip, $finalDist)) {
            @copy($tmpZip, $finalDist);
            @unlink($tmpZip);
        }
        @copy($finalDist, $publicDestDir . '/' . $targetName);
        clearstatcache(true, $finalDist);
        $finalLen = @filesize($finalDist) ?: $len;
        $sizeLabel = $finalLen > 1024 * 1024 ? number_format($finalLen / (1024 * 1024), 1) . ' MB' : round($finalLen / 1024) . ' KB';

        return [
            'path' => $finalDist,
            'fileName' => $targetName,
            'version' => $rawVer,
            'sizeBytes' => $finalLen,
            'sizeLabel' => $sizeLabel,
        ];
    }

    /**
     * Builds Chrome Web Store policy-compliant PakFlow_WebStore_v{rawVer}.zip from extension-webstore/
     * without touching extension-src/ or changing live user ZIP settings until Admin sets webStoreUrl.
     */
    public static function buildWebStoreZipToDisk(string $rawVer = '1.8', string $portalUrl = ''): ?array
    {
        if (!class_exists(\ZipArchive::class)) {
            return null;
        }
        $rawVer = ltrim(trim($rawVer), 'vV');
        if ($rawVer === '' || !preg_match('/^\d+(?:\.\d+){0,3}$/', $rawVer)) {
            return null;
        }
        $portalUrl = trim($portalUrl) !== '' ? rtrim(trim($portalUrl), '/') : '';
        if ($portalUrl !== '' && !preg_match('#^https?://#i', $portalUrl)) {
            $portalUrl = 'https://' . $portalUrl;
        }

        $root = dirname(__DIR__, 2);
        $wsSrcDir = $root . '/extension-webstore';
        if (!is_dir($wsSrcDir) || !is_file($wsSrcDir . '/manifest.json')) {
            return null;
        }

        $targetName = "PakFlow_WebStore_v{$rawVer}.zip";
        $distDestDir = $root . '/dist/downloads';
        $publicDestDir = $root . '/public/downloads';
        if (!is_dir($distDestDir)) @mkdir($distDestDir, 0775, true);
        if (!is_dir($publicDestDir)) @mkdir($publicDestDir, 0775, true);

        $tmpZip = $distDestDir . '/' . $targetName . '.tmp.' . bin2hex(random_bytes(4));
        $za = new \ZipArchive();
        if ($za->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $shortVer = preg_match('/^(\d+\.\d+)/', $rawVer, $vm) ? $vm[1] : $rawVer;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($wsSrcDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        $baseLen = strlen(rtrim($wsSrcDir, "/\\")) + 1;

        foreach ($it as $item) {
            if ($item->isDir()) {
                continue;
            }
            $fullPath = $item->getPathname();
            $rel = str_replace('\\', '/', substr($fullPath, $baseLen));
            if ($rel === 'manifest.json') {
                $man = json_decode((string)file_get_contents($fullPath), true);
                if (is_array($man)) {
                    $man['version'] = $rawVer;
                    $man['version_name'] = 'v' . $rawVer;
                    $isLocalPat = static fn($p): bool => preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#i', (string)$p) === 1;
                    if (!empty($man['host_permissions']) && is_array($man['host_permissions'])) {
                        $man['host_permissions'] = array_values(array_filter($man['host_permissions'], static fn($p) => !$isLocalPat($p)));
                    }
                    if (!empty($man['content_scripts']) && is_array($man['content_scripts'])) {
                        foreach ($man['content_scripts'] as $csIdx => $cs) {
                            if (!empty($cs['matches']) && is_array($cs['matches'])) {
                                $man['content_scripts'][$csIdx]['matches'] = array_values(array_filter($cs['matches'], static fn($p) => !$isLocalPat($p)));
                            }
                        }
                    }
                    $content = json_encode($man, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
                    $za->addFromString($rel, $content);
                } else {
                    $za->addFile($fullPath, $rel);
                }
            } elseif ($rel === 'popup.html') {
                $txt = (string)file_get_contents($fullPath);
                $txt = preg_replace('/(<span\s+class="top-version">)v?[^<]+(<\/span>)/i', '${1}v' . $rawVer . '${2}', $txt) ?? $txt;
                if ($portalUrl !== '' && preg_match('#^https?://#i', $portalUrl)) {
                    $txt = str_replace('https://flowbypak.com', $portalUrl, $txt);
                }
                $za->addFromString($rel, $txt);
            } elseif (in_array($rel, ['ctp-background.js', 'background.js', 'popup.js', 'popup-custom.js'], true)) {
                $txt = (string)file_get_contents($fullPath);
                $txt = preg_replace('/("X-PakFlow-Extension-Version"\s*:\s*")[^"]+(")/', '${1}' . $shortVer . '${2}', $txt) ?? $txt;
                $txt = preg_replace('/([?&]ext_v=)\d+(?:\.\d+)?/', '${1}' . $shortVer, $txt) ?? $txt;
                $txt = preg_replace('/(var _v=")[^"]+(")/', '${1}' . $shortVer . '${2}', $txt) ?? $txt;
                if ($portalUrl !== '' && preg_match('#^https?://#i', $portalUrl)) {
                    $txt = str_replace('"https://flowbypak.com"', '"' . $portalUrl . '"', $txt);
                }
                $za->addFromString($rel, $txt);
            } else {
                $za->addFile($fullPath, $rel);
            }
            $za->setExternalAttributesName($rel, \ZipArchive::OPSYS_UNIX, 0100644 << 16);
        }
        $za->close();

        clearstatcache(true, $tmpZip);
        $len = @filesize($tmpZip) ?: 0;
        if ($len < 50000) {
            @unlink($tmpZip);
            return null;
        }

        $finalDist = $distDestDir . '/' . $targetName;
        if (!@rename($tmpZip, $finalDist)) {
            @copy($tmpZip, $finalDist);
            @unlink($tmpZip);
        }
        @copy($finalDist, $publicDestDir . '/' . $targetName);
        clearstatcache(true, $finalDist);
        $finalLen = @filesize($finalDist) ?: $len;
        $sizeLabel = $finalLen > 1024 * 1024 ? number_format($finalLen / (1024 * 1024), 1) . ' MB' : round($finalLen / 1024) . ' KB';

        return [
            'path' => $finalDist,
            'fileName' => $targetName,
            'downloadUrl' => "/downloads/{$targetName}",
            'version' => $rawVer,
            'sizeBytes' => $finalLen,
            'sizeLabel' => $sizeLabel,
        ];
    }

    private static function buildWebStoreExtensionZip(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            Http::json(['success' => false, 'message' => 'PHP ZipArchive extension is not enabled on this server.'], 500);
        }
        $body = Http::body();
        $rawVer = ltrim(trim((string)($body['version'] ?? '1.8')), 'vV');
        if ($rawVer === '' || !preg_match('/^\d+(?:\.\d+){0,3}$/', $rawVer)) {
            Http::json(['success' => false, 'message' => 'Please enter a valid version number (e.g. 1.8 or 1.9)'], 400);
        }
        $portalUrl = trim((string)($body['portalUrl'] ?? ''));

        $built = self::buildWebStoreZipToDisk($rawVer, $portalUrl);
        if (!$built) {
            Http::json(['success' => false, 'message' => 'extension-webstore/ folder not found or unable to create ZIP archive.'], 500);
        }

        Http::json([
            'success' => true,
            'message' => "Chrome Web Store package v{$rawVer} ({$built['sizeLabel']}) built cleanly! Ready to upload to Chrome Developer Dashboard.",
            'package' => $built,
        ]);
    }

    private static function adminUpdateExtVersionRange(): void
    {
        $body = Http::body();
        $settings = Db::readSettings();

        $minRaw = trim((string)($body['minExtVersion'] ?? ''));
        $maxRaw = trim((string)($body['maxExtVersion'] ?? ''));

        if ($minRaw !== '') {
            $cleanMinRaw = ltrim($minRaw, 'vV');
            if (!preg_match('/^\d+(?:\.\d+){0,3}$/', $cleanMinRaw)) {
                Http::json(['success' => false, 'message' => 'Invalid Min Extension Version (example: 2.0 or 2.1)'], 400);
            }
            $cleanMin = Helpers::normalizeExtVersionString($cleanMinRaw, '1.5');
            if (version_compare($cleanMin, '1.0', '<')) {
                Http::json(['success' => false, 'message' => 'Min Extension Version must be >= 1.0'], 400);
            }
            $settings['minExtVersion'] = $cleanMin;
        }

        if ($maxRaw === '') {
            $settings['maxExtVersion'] = '';
        } else {
            $cleanMaxRaw = ltrim($maxRaw, 'vV');
            if (!preg_match('/^\d+(?:\.\d+){0,3}$/', $cleanMaxRaw)) {
                Http::json(['success' => false, 'message' => 'Invalid Max Extension Version (example: 2.2 or leave blank for Auto)'], 400);
            }
            $cleanMax = Helpers::normalizeExtVersionString($cleanMaxRaw, '2.0');
            $curMin = Helpers::normalizeExtVersionString($settings['minExtVersion'] ?? Helpers::MIN_PAKFLOW_EXT_VERSION, '1.5');
            if (version_compare($cleanMax, $curMin, '<')) {
                Http::json(['success' => false, 'message' => "Max Extension Version (v{$cleanMax}) cannot be lower than Min Extension Version (v{$curMin})."], 400);
            }
            $settings['maxExtVersion'] = $cleanMax;
        }

        Db::writeSettings($settings);
        $range = Helpers::getAllowedExtVersionRange($settings);
        $modeNote = ($settings['maxExtVersion'] ?? '') !== '' ? "v{$range['min']} – v{$range['max']}" : "v{$range['min']} – v{$range['max']} (Auto Max)";
        Http::json([
            'success' => true,
            'message' => "Allowed extension version range updated: {$modeNote}",
            'minExtVersion' => $range['min'],
            'maxExtVersion' => (string)($settings['maxExtVersion'] ?? ''),
            'effectiveMaxExtVersion' => $range['max'],
        ]);
    }

    private static function regenerateExtensionZip(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            Http::json(['success' => false, 'message' => 'PHP ZipArchive extension is not enabled on this server.'], 500);
        }
        $body = Http::body();
        $rawVer = trim((string)($body['version'] ?? ''));
        $rawVer = ltrim($rawVer, 'vV');
        if ($rawVer === '' || !preg_match('/^\d+(?:\.\d+){0,3}$/', $rawVer)) {
            Http::json(['success' => false, 'message' => 'Please enter a valid version number (e.g. 1.8 or 2.0)'], 400);
        }
        $releaseNote = trim((string)($body['releaseNote'] ?? ''));
        $portalUrl = trim((string)($body['portalUrl'] ?? ''));
        $minVerRaw = $body['minExtVersion'] ?? null;
        $maxVerRaw = $body['maxExtVersion'] ?? null;

        $root = dirname(__DIR__, 2);
        if (!is_dir($root . '/extension-src') || !is_file($root . '/extension-src/manifest.json')) {
            Http::json(['success' => false, 'message' => 'extension-src/ folder not found on server. Deploy latest Git repo first.'], 404);
        }

        $built = self::buildExtensionZipToDisk($rawVer, $portalUrl);
        if (!$built) {
            Http::json(['success' => false, 'message' => 'Unable to create valid ZIP archive in dist/downloads'], 500);
        }

        $targetName = $built['fileName'];
        $sizeLabel = $built['sizeLabel'];
        $nowIso = Db::isoNow();

        $settings = Db::readSettings();
        $existing = $settings['extensions']['flow'] ?? Db::defaultSettings()['extensions']['flow'];
        $extEntry = array_merge($existing, [
            'title' => $existing['title'] ?? 'Google Flow (Veo 3.1) Extension',
            'fileName' => $targetName,
            'version' => $rawVer,
            'fileSize' => $sizeLabel,
            'downloadUrl' => "/downloads/$targetName",
            'releaseNote' => $releaseNote,
            'updatedAt' => $nowIso,
        ]);
        $settings['extensions']['flow'] = $extEntry;
        $settings['windowsApp'] = array_merge($settings['windowsApp'] ?? [], [
            'fileName' => $targetName,
            'version' => $rawVer,
            'fileSize' => $sizeLabel,
            'downloadUrl' => "/downloads/$targetName",
            'updatedAt' => $nowIso,
        ]);
        if ($minVerRaw !== null && trim((string)$minVerRaw) !== '') {
            $cleanMin = Helpers::normalizeExtVersionString($minVerRaw, '1.5');
            if (version_compare($cleanMin, '1.0', '>=')) {
                $settings['minExtVersion'] = $cleanMin;
            }
        }
        $normNewVer = Helpers::normalizeExtVersionString($rawVer, '1.5');
        if ($maxVerRaw !== null) {
            $trimMax = trim((string)$maxVerRaw);
            if ($trimMax === '') {
                $settings['maxExtVersion'] = '';
            } else {
                $cleanMax = Helpers::normalizeExtVersionString($trimMax, $normNewVer);
                if (version_compare($cleanMax, $normNewVer, '<')) {
                    $cleanMax = $normNewVer;
                }
                $settings['maxExtVersion'] = $cleanMax;
            }
        } elseif (trim((string)($settings['maxExtVersion'] ?? '')) !== '') {
            $existingMax = Helpers::normalizeExtVersionString($settings['maxExtVersion'], $normNewVer);
            if (version_compare($existingMax, $normNewVer, '<')) {
                $settings['maxExtVersion'] = $normNewVer;
            }
        }
        // Keep Soft Update Banner version & URL synced with newly published extension release (never advertise an older v2.0 ZIP after publishing v2.1!)
        if (!is_array($settings['accessPolicy'] ?? null)) {
            $settings['accessPolicy'] = [];
        }
        $curBannerVer = ltrim(trim((string)($settings['accessPolicy']['softUpdateBannerVersion'] ?? '')), 'vV');
        if ($curBannerVer === '' || version_compare($normNewVer, $curBannerVer, '>')) {
            $settings['accessPolicy']['softUpdateBannerVersion'] = $rawVer;
        }
        $curBannerUrl = trim((string)($settings['accessPolicy']['softUpdateBannerUrl'] ?? ''));
        if ($curBannerUrl === '' || preg_match('#^/downloads/PakFlow_v[0-9.]+\.zip$#i', $curBannerUrl)) {
            $settings['accessPolicy']['softUpdateBannerUrl'] = '/downloads/latest';
        }
        Db::writeSettings($settings);

        $effRange = Helpers::getAllowedExtVersionRange($settings);
        Http::json([
            'success' => true,
            'message' => "Extension v{$rawVer} ({$sizeLabel}) generated & live for all users!",
            'extension' => $extEntry,
            'minExtVersion' => $effRange['min'],
            'maxExtVersion' => trim((string)($settings['maxExtVersion'] ?? '')),
            'effectiveMaxExtVersion' => $effRange['max'],
        ]);
    }

    private static function uploadApp(): void
    {
        $body = Http::body();
        $fileName = $body['fileName'] ?? '';
        $fileData = $body['fileData'] ?? '';
        $downloadUrl = $body['downloadUrl'] ?? '';
        $version = $body['version'] ?? '';
        $instructions = $body['instructions'] ?? '';

        $current = Db::readSettings();
        $root = dirname(__DIR__, 2);

        if ($fileData) {
            $cleanBase64 = preg_replace('/^data:.*?,/', '', (string)$fileData) ?? '';
            $buffer = base64_decode($cleanBase64, true);
            if ($buffer === false) {
                Http::json(['error' => 'UploadFailed', 'message' => 'Invalid base64 data'], 500);
            }
            $targetName = ($fileName && str_ends_with(strtolower((string)$fileName), '.exe')) ? basename((string)$fileName) : 'PakFlow-Setup.exe';
            $publicDestDir = $root . '/public/downloads';
            $distDestDir = $root . '/dist/downloads';
            if (!is_dir($publicDestDir)) @mkdir($publicDestDir, 0775, true);
            if (!is_dir($distDestDir)) @mkdir($distDestDir, 0775, true);
            file_put_contents("$publicDestDir/$targetName", $buffer);
            if (is_dir($root . '/dist')) {
                file_put_contents("$distDestDir/$targetName", $buffer);
            }
            $sizeMB = number_format(strlen($buffer) / (1024 * 1024), 1) . ' MB';
            $current['windowsApp'] = array_merge($current['windowsApp'] ?? [], [
                'fileName' => $targetName,
                'fileSize' => $sizeMB,
                'version' => $version ?: ($current['windowsApp']['version'] ?? '1.2.0'),
                'downloadUrl' => "/downloads/$targetName",
                'updatedAt' => Db::isoNow(),
                'instructions' => $instructions ?: ($current['windowsApp']['instructions'] ?? ''),
            ]);
            Db::writeSettings($current);
            Http::json(['success' => true, 'message' => "App uploaded successfully ($sizeMB)", 'windowsApp' => $current['windowsApp']]);
        }

        if ($downloadUrl) {
            $current['windowsApp'] = array_merge($current['windowsApp'] ?? [], [
                'downloadUrl' => trim((string)$downloadUrl),
                'version' => $version ?: ($current['windowsApp']['version'] ?? '1.2.0'),
                'updatedAt' => Db::isoNow(),
                'instructions' => $instructions ?: ($current['windowsApp']['instructions'] ?? ''),
            ]);
            Db::writeSettings($current);
            Http::json(['success' => true, 'message' => 'Extension link updated successfully', 'windowsApp' => $current['windowsApp']]);
        }

        Http::json(['error' => 'MissingData', 'message' => 'Please provide a file or download URL'], 400);
    }

    private static function downloadApp(): void
    {
        $settings = Db::readSettings();
        $appInfo = $settings['windowsApp'] ?? [];
        $downloadUrl = (string)($appInfo['downloadUrl'] ?? '/downloads/PakFlow-Setup.exe');
        if (str_starts_with($downloadUrl, 'http://') || str_starts_with($downloadUrl, 'https://')) {
            header("Location: $downloadUrl", true, 302);
            exit;
        }
        $fileName = (string)($appInfo['fileName'] ?? 'PakFlow-Setup.exe');
        $filePath = dirname(__DIR__, 2) . '/public/downloads/' . $fileName;
        if (is_file($filePath)) {
            Http::sendFile($filePath, 'application/vnd.microsoft.portable-executable', $fileName);
        }
        header("Location: /downloads/$fileName", true, 302);
        exit;
    }

    private static function uploadExtension(): void
    {
        $body = Http::body();
        $type = $body['type'] ?? '';
        $fileName = $body['fileName'] ?? '';
        $fileData = $body['fileData'] ?? '';
        $downloadUrl = $body['downloadUrl'] ?? '';
        $version = $body['version'] ?? '';
        $instructions = $body['instructions'] ?? '';

        $current = Db::readSettings();
        $extType = ($type === 'flow' || $type === 'googleFlow') ? 'flow' : 'chatTools';
        if (empty($current['extensions'])) {
            $current['extensions'] = Db::defaultSettings()['extensions'];
        }
        $existing = $current['extensions'][$extType] ?? [];
        $root = dirname(__DIR__, 2);

        if ($fileData) {
            $cleanBase64 = preg_replace('/^data:.*?,/', '', (string)$fileData) ?? '';
            $buffer = base64_decode($cleanBase64, true);
            if ($buffer === false) {
                Http::json(['error' => 'UploadFailed', 'message' => 'Invalid base64 data'], 500);
            }
            $defaultName = $extType === 'flow' ? 'PakFlow_v1.7.zip' : 'Social_Pak_Extension.zip';
            $safeInputName = $fileName ? basename(trim((string)$fileName)) : '';
            $targetName = ($safeInputName && str_ends_with(strtolower($safeInputName), '.zip')) ? $safeInputName : $defaultName;

            $publicDestDir = $root . '/public/downloads';
            $distDestDir = $root . '/dist/downloads';
            if (!is_dir($publicDestDir)) @mkdir($publicDestDir, 0775, true);
            if (!is_dir($distDestDir)) @mkdir($distDestDir, 0775, true);

            $mirrors = $extType === 'flow'
                ? array_unique([$targetName, 'PakFlow_v1.7.zip', 'Pakflow1.7.zip', 'PakFlow_v1.6.zip', 'PakFlow_v1.5.zip', 'Pakflow1.5.zip', 'PakFlow_v1.4.zip', 'Pakflow1.4.zip', 'PakFlow_v1.3.zip', 'Pakflow1.3.zip', 'PakFlow_v1.2.zip', 'PakFlow_v1.1.zip'])
                : array_unique([$targetName, 'Social_Pak_Extension.zip', 'PakFlow_AI_Tools_Extension.zip', 'PakFlow_Extension_v1.0.2.zip']);

            foreach ($mirrors as $name) {
                file_put_contents("$publicDestDir/$name", $buffer);
                if (is_dir($root . '/dist')) {
                    file_put_contents("$distDestDir/$name", $buffer);
                }
            }

            $len = strlen($buffer);
            $sizeKB = $len > 1024 * 1024 ? number_format($len / (1024 * 1024), 1) . ' MB' : round($len / 1024) . ' KB';
            $current['extensions'][$extType] = array_merge($existing, [
                'fileName' => $targetName,
                'fileSize' => $sizeKB,
                'version' => $version ?: ($existing['version'] ?? ($extType === 'flow' ? '1.7' : '1.1')),
                'downloadUrl' => "/downloads/$targetName",
                'releaseNote' => trim((string)($body['releaseNote'] ?? ($existing['releaseNote'] ?? ''))),
                'updatedAt' => Db::isoNow(),
                'instructions' => $instructions ?: ($existing['instructions'] ?? ''),
            ]);
            Db::writeSettings($current);
            $label = $extType === 'flow' ? 'Google Flow' : 'AI Chatbots';
            Http::json([
                'success' => true,
                'message' => "$label Extension uploaded successfully ($sizeKB)",
                'extension' => $current['extensions'][$extType],
                'extensions' => $current['extensions'],
            ]);
        }

        if ($downloadUrl) {
            $resolvedUrl = trim((string)$downloadUrl);
            $resolvedFileName = (string)($existing['fileName'] ?? ($extType === 'flow' ? 'PakFlow_v1.7.zip' : 'Social_Pak_Extension.zip'));
            if (str_starts_with($resolvedUrl, '/downloads/') && str_ends_with(strtolower($resolvedUrl), '.zip')) {
                $resolvedFileName = basename($resolvedUrl);
            }
            $current['extensions'][$extType] = array_merge($existing, [
                'fileName' => $resolvedFileName,
                'downloadUrl' => $resolvedUrl,
                'version' => $version ?: ($existing['version'] ?? ($extType === 'flow' ? '1.7' : '1.1')),
                'updatedAt' => Db::isoNow(),
                'instructions' => $instructions ?: ($existing['instructions'] ?? ''),
            ]);
            Db::writeSettings($current);
            $label = $extType === 'flow' ? 'Google Flow' : 'AI Chatbots';
            Http::json([
                'success' => true,
                'message' => "$label extension link updated successfully",
                'extension' => $current['extensions'][$extType],
                'extensions' => $current['extensions'],
            ]);
        }

        Http::json(['error' => 'MissingData', 'message' => 'Please provide a zip file or download URL'], 400);
    }

    private static function downloadExtension(string $extKey): void
    {
        $settings = Db::readSettings();
        $extInfo = $settings['extensions'][$extKey] ?? [];
        $downloadUrl = trim((string)($extInfo['downloadUrl'] ?? ''));
        if (str_starts_with($downloadUrl, 'http://') || str_starts_with($downloadUrl, 'https://')) {
            header("Location: $downloadUrl", true, 302);
            exit;
        }
        $defaultName = $extKey === 'flow' ? 'PakFlow_v1.7.zip' : 'Social_Pak_Extension.zip';
        $configuredName = (string)($extInfo['fileName'] ?? ($downloadUrl ? basename($downloadUrl) : $defaultName));
        $candidates = $extKey === 'flow'
            ? array_unique([$configuredName, 'PakFlow_v1.7.zip', 'Pakflow1.7.zip', 'PakFlow_v1.6.zip', 'PakFlow_v1.5.zip', 'Pakflow1.5.zip', 'PakFlow_v1.4.zip', 'Pakflow1.4.zip', 'PakFlow_v1.3.zip', 'Pakflow1.3.zip', 'PakFlow_v1.2.zip', 'PakFlow_v1.1.zip', 'pakflowv1.1.zip', 'FlowByPak_Extension_Final.zip'])
            : array_unique([$configuredName, 'Social_Pak_Extension.zip', 'PakFlow_AI_Tools_Extension.zip', 'PakFlow_Extension_v1.0.2.zip']);

        $root = dirname(__DIR__, 2);
        $isValidZip = static function (string $path): bool {
            clearstatcache(true, $path);
            if (!is_file($path) || !is_readable($path) || (@filesize($path) ?: 0) < 50000) {
                return false;
            }
            $fh = @fopen($path, 'rb');
            if (!$fh) return false;
            $sig = fread($fh, 4);
            fclose($fh);
            return $sig === "PK\x03\x04";
        };
        foreach ($candidates as $name) {
            foreach (["$root/dist/downloads/$name", "$root/public/downloads/$name"] as $f) {
                if ($isValidZip($f)) {
                    Http::sendFile($f, 'application/zip', $configuredName, 'no-store, no-cache, must-revalidate');
                }
            }
        }
        if ($extKey === 'flow') {
            $verToBuild = ltrim(trim((string)($extInfo['version'] ?? '1.7')), 'vV');
            if ($verToBuild === '' || !preg_match('/^\d+(?:\.\d+){0,3}$/', $verToBuild)) {
                $verToBuild = '1.7';
            }
            $rebuilt = self::buildExtensionZipToDisk($verToBuild);
            if ($rebuilt && $isValidZip($rebuilt['path'])) {
                Http::sendFile($rebuilt['path'], 'application/zip', $rebuilt['fileName'], 'no-store, no-cache, must-revalidate');
            }
        }
        Http::json(['success' => false, 'error' => ($extKey === 'flow' ? 'Google Flow' : 'AI Chatbots') . ' Extension package not found.'], 404);
    }

    private static function surfsharkLoginCode(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $body = Http::body();
        $rawCode = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string)($body['code'] ?? '')))) ?? '';
        if (strlen($rawCode) !== 6) {
            Http::json(['success' => false, 'error' => 'InvalidCode', 'message' => 'Please enter a valid 6-character Surfshark login code.'], 400);
        }

        if (Helpers::isRequestDeviceRevoked()) {
            Http::json([
                'success' => false,
                'error' => 'device_session_revoked',
                'loggedOutOtherDevice' => true,
                'message' => 'Your account was logged in on another device. Only 1 active device is allowed at a time.',
            ], 401);
        }

        $matchedUser = null;
        $token = Helpers::getBearerToken();
        if ($token) {
            $payload = Db::verifyToken($token);
            if ($payload && (!empty($payload['userId']) || !empty($payload['email']))) {
                $matchedUser = Helpers::findUserByTokenPayload(Db::readUsers(), $payload);
            }
        }

        $userPlanLower = strtolower((string)($matchedUser['plan'] ?? 'basic'));
        if (
            !$matchedUser ||
            !empty($matchedUser['flowLocked']) ||
            !empty($matchedUser['extensionLocked']) ||
            Helpers::isRequestFlowLocked() ||
            in_array($userPlanLower, ['basic', 'free', 'trial', 'vibe', 'starter'], true)
        ) {
            Http::json([
                'success' => false,
                'error' => 'PlanLocked',
                'planLocked' => true,
                'message' => 'Surfshark VPN login is locked on the Basic Plan. Please upgrade your plan to unlock Surfshark VPN.',
            ], 403);
        }

        $entry = [
            'id' => 'ss_' . (int)round(microtime(true) * 1000) . '_' . bin2hex(random_bytes(3)),
            'code' => $rawCode,
            'userId' => $matchedUser['id'] ?? null,
            'username' => $matchedUser['username'] ?? ($matchedUser['name'] ?? ($body['username'] ?? 'Guest User')),
            'email' => $matchedUser['email'] ?? ($body['email'] ?? ''),
            'plan' => $matchedUser['plan'] ?? 'basic',
            'submittedAt' => Db::isoNow(),
            'completedAt' => null,
            'status' => 'pending',
        ];

        $settings = Db::readSettings();
        $list = is_array($settings['surfsharkCodes'] ?? null) ? $settings['surfsharkCodes'] : [];
        array_unshift($list, $entry);
        $settings['surfsharkCodes'] = array_slice($list, 0, 200);
        Db::writeSettings($settings);

        $surfsharkToken = Env::get('SURFSHARK_TOKEN', (string)($settings['surfsharkToken'] ?? ''));
        if ($surfsharkToken !== '' && function_exists('curl_init')) {
            $ch = curl_init('https://api.surfshark.com/v1/auth/code');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', "Authorization: Bearer $surfsharkToken"],
                CURLOPT_POSTFIELDS => json_encode(['code' => $rawCode]),
            ]);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 300) {
                $entry['status'] = 'done';
                $entry['completedAt'] = Db::isoNow();
                $settings['surfsharkCodes'][0] = $entry;
                Db::writeSettings($settings);
            }
        }

        Http::json([
            'success' => true,
            'id' => $entry['id'],
            'status' => $entry['status'],
            'code' => $rawCode,
            'entry' => $entry,
            'message' => $entry['status'] === 'done'
                ? 'Done! Your Surfshark extension will log in automatically within seconds â€” connect to United States!'
                : 'Code submitted! Waiting for Admin approval â€” once Done appears, your extension logs in automatically!',
        ]);
    }

    /**
     * Handles both single-shot and chunked multipart uploads so large .exe / .apk files
     * NEVER hit Nginx 413 Payload Too Large or PHP upload_max_filesize limits.
     */
    private static function receivePossiblyChunkedUpload(string $fieldName, string $targetDir, string $fallbackName): array
    {
        if (empty($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
            Http::json(['success' => false, 'error' => 'NoFile', 'message' => 'No file received by server. If uploading a large file, try again — chunked upload is active.'], 400);
        }
        $file = $_FILES[$fieldName];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errCode = (int)($file['error'] ?? 0);
            $msg = ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE)
                ? 'Chunk exceeds PHP upload_max_filesize limit.'
                : ('Upload failed (PHP error code ' . $errCode . ').');
            Http::json(['success' => false, 'error' => 'UploadError', 'message' => $msg], 400);
        }
        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Http::json(['success' => false, 'error' => 'InvalidUpload', 'message' => 'Invalid uploaded file data.'], 400);
        }
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            Http::json(['success' => false, 'error' => 'DirError', 'message' => 'Could not create upload directory on server. Check permissions on data/.'], 500);
        }

        $totalChunks = max(1, (int)($_POST['totalChunks'] ?? 1));
        $chunkIndex = max(0, (int)($_POST['chunkIndex'] ?? 0));
        $origName = basename((string)($_POST['fileName'] ?? ($file['name'] ?? $fallbackName)));
        if ($origName === '' || $origName === 'blob') {
            $origName = $fallbackName;
        }

        if ($totalChunks <= 1) {
            return ['complete' => true, 'assembledPath' => $tmpPath, 'isTempAssembled' => false, 'origName' => $origName];
        }

        $rawUid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['uploadId'] ?? ''));
        if ($rawUid === '' || strlen($rawUid) < 6) {
            Http::json(['success' => false, 'error' => 'InvalidUploadId', 'message' => 'Missing chunked uploadId.'], 400);
        }
        $chunksDir = $targetDir . DIRECTORY_SEPARATOR . '.chunks';
        if (!is_dir($chunksDir)) {
            @mkdir($chunksDir, 0775, true);
        }
        // Clean stale .part files older than 2 hours
        foreach (glob($chunksDir . DIRECTORY_SEPARATOR . '*.part') ?: [] as $oldPart) {
            if ((time() - (@filemtime($oldPart) ?: time())) > 7200) {
                @unlink($oldPart);
            }
        }
        $partPath = $chunksDir . DIRECTORY_SEPARATOR . $rawUid . '.part';
        if ($chunkIndex === 0 && is_file($partPath)) {
            @unlink($partPath);
        }
        $in = @fopen($tmpPath, 'rb');
        $out = @fopen($partPath, $chunkIndex === 0 ? 'wb' : 'ab');
        if (!$in || !$out) {
            if ($in) fclose($in);
            if ($out) fclose($out);
            Http::json(['success' => false, 'error' => 'ChunkWriteFailed', 'message' => 'Failed to write upload chunk to server disk.'], 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        if ($chunkIndex + 1 < $totalChunks) {
            return ['complete' => false, 'chunkIndex' => $chunkIndex, 'totalChunks' => $totalChunks, 'origName' => $origName];
        }
        return ['complete' => true, 'assembledPath' => $partPath, 'isTempAssembled' => true, 'origName' => $origName];
    }

    private static function uploadMobileAppApk(): void
    {
        $mobDir = Db::dataDir() . DIRECTORY_SEPARATOR . 'mobile_app';
        $rx = self::receivePossiblyChunkedUpload('apk', $mobDir, 'PakFlow_Android.apk');
        if (empty($rx['complete'])) {
            Http::json([
                'success' => true,
                'partial' => true,
                'chunkIndex' => $rx['chunkIndex'],
                'totalChunks' => $rx['totalChunks'],
            ]);
        }

        $origName = (string)$rx['origName'];
        $srcPath = (string)$rx['assembledPath'];
        $isAssembled = !empty($rx['isTempAssembled']);
        if (!str_ends_with(strtolower($origName), '.apk')) {
            if ($isAssembled) @unlink($srcPath);
            Http::json(['success' => false, 'error' => 'InvalidFile', 'message' => 'Only .apk Android package files are allowed.'], 400);
        }
        // Verify APK ZIP magic header (PK\x03\x04)
        $fh = @fopen($srcPath, 'rb');
        $sig = $fh ? fread($fh, 4) : '';
        if ($fh) fclose($fh);
        if ($sig !== "PK\x03\x04") {
            if ($isAssembled) @unlink($srcPath);
            Http::json(['success' => false, 'error' => 'InvalidApk', 'message' => 'Uploaded file is not a valid Android APK archive.'], 400);
        }

        $rawVer = trim((string)($_POST['version'] ?? ''));
        if ($rawVer === '' && preg_match('/v?(\d+\.\d+(?:\.\d+)?)/i', $origName, $vm)) {
            $rawVer = $vm[1];
        }
        $cleanVer = preg_replace('/[^0-9A-Za-z._-]/', '', ltrim($rawVer !== '' ? $rawVer : '2.7', 'vV')) ?: '2.7';
        $safeFileName = 'PakFlow_Android_v' . $cleanVer . '.apk';

        foreach (glob($mobDir . DIRECTORY_SEPARATOR . '*.apk') ?: [] as $oldApk) {
            @unlink($oldApk);
        }
        $destPath = $mobDir . DIRECTORY_SEPARATOR . $safeFileName;
        $saved = $isAssembled ? @rename($srcPath, $destPath) : @move_uploaded_file($srcPath, $destPath);
        if (!$saved) {
            if ($isAssembled) @unlink($srcPath);
            Http::json(['success' => false, 'error' => 'SaveFailed', 'message' => 'Could not save APK to data/mobile_app/. Check folder permissions.'], 500);
        }

        $bytes = @filesize($destPath) ?: 0;
        $sizeLabel = $bytes >= 1048576
            ? (round($bytes / 1048576, 1) . ' MB')
            : (max(1, (int)round($bytes / 1024)) . ' KB');

        $settings = Db::readSettings();
        $curMob = is_array($settings['mobileApp'] ?? null) ? $settings['mobileApp'] : [];
        $mobileApp = array_merge($curMob, [
            'enabled' => true,
            'title' => 'PakFlow Android App',
            'version' => $cleanVer,
            'forceUpdate' => !empty($curMob['forceUpdate']),
            'releaseNotes' => (string)($curMob['releaseNotes'] ?? ''),
            'fileName' => $safeFileName,
            'fileSize' => $sizeLabel,
            'downloadUrl' => '/downloads/mobile-app',
            'updatedAt' => Db::isoNow(),
        ]);
        $settings['mobileApp'] = $mobileApp;
        Db::writeSettings($settings);

        Http::json([
            'success' => true,
            'message' => "Android APK v{$cleanVer} ({$sizeLabel}) uploaded and enabled on User Portal!",
            'mobileApp' => $mobileApp,
        ]);
    }

    private static function uploadDesktopAppFile(): void
    {
        $deskDir = Db::dataDir() . DIRECTORY_SEPARATOR . 'desktop_app';
        $rx = self::receivePossiblyChunkedUpload('file', $deskDir, 'PakFlow-Setup.exe');
        if (empty($rx['complete'])) {
            Http::json([
                'success' => true,
                'partial' => true,
                'chunkIndex' => $rx['chunkIndex'],
                'totalChunks' => $rx['totalChunks'],
            ]);
        }

        $origName = (string)$rx['origName'];
        $srcPath = (string)$rx['assembledPath'];
        $isAssembled = !empty($rx['isTempAssembled']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['exe', 'yml', 'yaml', 'blockmap', 'dmg', 'zip'], true)) {
            if ($isAssembled) @unlink($srcPath);
            Http::json(['success' => false, 'error' => 'Allowed desktop release formats: .exe, .yml, .blockmap, .dmg, .zip'], 400);
        }
        $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
        if ($safeBase === '' || $safeBase === null) {
            $safeBase = 'PakFlow-Setup.' . $ext;
        }
        $destPath = $deskDir . DIRECTORY_SEPARATOR . $safeBase;
        $saved = $isAssembled ? @rename($srcPath, $destPath) : @move_uploaded_file($srcPath, $destPath);
        if (!$saved) {
            if ($isAssembled) @unlink($srcPath);
            Http::json(['success' => false, 'error' => 'Failed to save desktop release file on server. Check permissions on data/desktop_app/.'], 500);
        }

        $bytes = @filesize($destPath) ?: 0;
        $sizeLabel = $bytes >= 1048576
            ? (round($bytes / 1048576, 1) . ' MB')
            : (max(1, (int)round($bytes / 1024)) . ' KB');

        $rawVer = trim((string)($_POST['version'] ?? ''));
        $cleanVer = ltrim($rawVer, 'vV');
        if ($cleanVer === '' && preg_match('/(\d+\.\d+(?:\.\d+)?)/', $safeBase, $vm)) {
            $cleanVer = $vm[1];
        }

        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['desktopApp'];
        $cur = array_merge($defaults, is_array($settings['desktopApp'] ?? null) ? $settings['desktopApp'] : []);
        if ($cleanVer !== '') {
            $cur['version'] = $cleanVer;
        }
        if (in_array($ext, ['exe', 'dmg', 'zip'], true)) {
            $cur['enabled'] = true;
            $cur['fileName'] = $safeBase;
            $cur['fileSize'] = $sizeLabel;
            $cur['downloadUrl'] = '/downloads/desktop/' . rawurlencode($safeBase);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'https';
            $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'flowbypak.com'));
            if ($host === '' || stripos($host, 'localhost') !== false || str_starts_with($host, '127.0.0.1')) {
                $host = 'flowbypak.com';
            }
            $cur['updateFeedUrl'] = $scheme . '://' . $host . '/downloads/desktop/';
            // Auto-generate a valid electron-updater latest.yml when a Windows .exe is uploaded
            // so existing installed Desktop Apps auto-update immediately even without uploading latest.yml separately!
            if ($ext === 'exe') {
                $verForYml = $cleanVer !== '' ? $cleanVer : ltrim(trim((string)($cur['version'] ?? '1.0.10')), 'vV');
                if ($verForYml === '') {
                    $verForYml = '1.0.10';
                }
                $sha512B64 = base64_encode((string)@hash_file('sha512', $destPath, true));
                $releaseIso = gmdate('Y-m-d\TH:i:s.000\Z');
                $ymlContent = "version: {$verForYml}\n"
                    . "files:\n"
                    . "  - url: {$safeBase}\n"
                    . "    sha512: {$sha512B64}\n"
                    . "    size: {$bytes}\n"
                    . "path: {$safeBase}\n"
                    . "sha512: {$sha512B64}\n"
                    . "releaseDate: '{$releaseIso}'\n";
                @file_put_contents($deskDir . DIRECTORY_SEPARATOR . 'latest.yml', $ymlContent);
            }
        } elseif ($ext === 'yml' || $ext === 'yaml') {
            $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'flowbypak.com'));
            if ($host === '' || stripos($host, 'localhost') !== false || str_starts_with($host, '127.0.0.1')) {
                $host = 'flowbypak.com';
            }
            $cur['updateFeedUrl'] = 'https://' . $host . '/downloads/desktop/';
            // Extract version from uploaded latest.yml if version field was left blank
            $ymlTxt = (string)@file_get_contents($destPath);
            if (preg_match('/^\s*version\s*:\s*["\']?([0-9]+\.[0-9]+(?:\.[0-9]+)?)["\']?/mi', $ymlTxt, $ym)) {
                $cur['version'] = $ym[1];
            }
        }
        $cur['updatedAt'] = Db::isoNow();
        $settings['desktopApp'] = $cur;
        Db::writeSettings($settings);

        Http::json([
            'success' => true,
            'message' => $ext === 'exe'
                ? "Uploaded {$safeBase} ({$sizeLabel}), auto-generated latest.yml, and pointed Auto-Update Feed to {$cur['updateFeedUrl']}!"
                : "Uploaded {$safeBase} ({$sizeLabel}) for PakFlow Desktop App!",
            'fileName' => $safeBase,
            'fileSize' => $sizeLabel,
            'desktopApp' => $cur,
        ]);
    }

    private static function adminReportsOverview(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $now = time();
        $pktOffset = 5 * 3600;
        $todayPkt = gmdate('Y-m-d', $now + $pktOffset);
        $daysWindow = max(7, min(30, (int)(Http::query('days') ?? 14)));
        $ipWindowMin = max(5, min(1440, (int)(Http::query('windowMinutes') ?? 60)));

        $users = Db::readUsers();
        $resellers = Db::readResellers();
        $settings = Db::readSettings();
        $accessPolicy = array_merge(
            Db::defaultSettings()['accessPolicy'],
            is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []
        );

        $usersById = [];
        $resellersById = [];
        foreach ($resellers as $r) {
            if (!is_array($r) || !isset($r['id'])) {
                continue;
            }
            $resellersById[(int)$r['id']] = $r;
        }

        // Daily trend buckets (PKT date keys)
        $dailyBuckets = [];
        for ($d = 0; $d < $daysWindow; $d++) {
            $dayKey = gmdate('Y-m-d', ($now + $pktOffset) - ($d * 86400));
            $dailyBuckets[$dayKey] = [
                'date' => $dayKey,
                'newUsers' => 0,
                'newDirectPaid' => 0,
                'newReseller' => 0,
                'newSiteTrial' => 0,
                'expiredCount' => 0,
                'netChange' => 0,
            ];
        }

        $todayStats = [
            'date' => $todayPkt,
            'newToday' => 0,
            'newDirectToday' => 0,
            'newResellerToday' => 0,
            'newTrialToday' => 0,
            'expiredToday' => 0,
            'expiringNext24h' => 0,
            'totalUsers' => count($users),
            'activeUsers' => 0,
            'expiredUsers' => 0,
            'suspendedUsers' => 0,
            'multiDeviceUsersTotal' => 0,
            'resellerMultiDeviceUsers' => 0,
        ];

        $resellerDeviceStats = [];
        foreach ($resellers as $r) {
            if (!is_array($r) || !isset($r['id'])) {
                continue;
            }
            $rid = (int)$r['id'];
            $resellerDeviceStats[$rid] = [
                'id' => $rid,
                'name' => (string)($r['name'] ?? ''),
                'email' => (string)($r['email'] ?? ''),
                'status' => (string)($r['status'] ?? 'active'),
                'allowMultiDevice' => !empty($r['allowMultiDevice']),
                'totalUsers' => 0,
                'activeUsers' => 0,
                'multiDeviceUsers' => 0,
                'totalDevicesAllocated' => 0,
                'extraDevices' => 0,
            ];
        }

        $unauthorizedMultiDevUsers = 0;
        $multiDeviceUsersList = [];

        foreach ($users as $u) {
            if (!is_array($u) || !isset($u['id'])) {
                continue;
            }
            $uid = (int)$u['id'];
            $usersById[$uid] = $u;

            $planLower = strtolower((string)($u['plan'] ?? 'basic'));
            $statusLower = strtolower((string)($u['status'] ?? 'active'));
            $isSuspended = ($statusLower === 'suspended' || !empty($u['isLocked']));
            $isBasic = in_array($planLower, ['basic', 'free', ''], true);
            $isDemo = ($planLower === 'demo' || !empty($u['isDemo']));
            $hasReseller = isset($u['resellerId']) && $u['resellerId'] !== null && $u['resellerId'] !== '';
            $rid = $hasReseller ? (int)$u['resellerId'] : 0;
            $maxDev = max(1, (int)($u['maxDevices'] ?? 1));

            $expTs = !empty($u['planExpiresAt']) ? (strtotime((string)$u['planExpiresAt']) ?: 0) : 0;
            $createdTs = !empty($u['createdAt']) ? (strtotime((string)$u['createdAt']) ?: 0) : 0;

            $isActiveNow = !$isSuspended && !$isBasic && $expTs > $now;
            if ($isSuspended) {
                $todayStats['suspendedUsers']++;
            } elseif ($isActiveNow) {
                $todayStats['activeUsers']++;
            } elseif (!$isBasic) {
                $todayStats['expiredUsers']++;
            }

            if ($isActiveNow && $expTs > $now && $expTs <= ($now + 86400)) {
                $todayStats['expiringNext24h']++;
            }

            if ($createdTs > 0) {
                $cDay = gmdate('Y-m-d', $createdTs + $pktOffset);
                if (isset($dailyBuckets[$cDay])) {
                    $dailyBuckets[$cDay]['newUsers']++;
                    if ($hasReseller) {
                        $dailyBuckets[$cDay]['newReseller']++;
                    } elseif ($isDemo) {
                        $dailyBuckets[$cDay]['newSiteTrial']++;
                    } else {
                        $dailyBuckets[$cDay]['newDirectPaid']++;
                    }
                }
                if ($cDay === $todayPkt) {
                    $todayStats['newToday']++;
                    if ($hasReseller) {
                        $todayStats['newResellerToday']++;
                    } elseif ($isDemo) {
                        $todayStats['newTrialToday']++;
                    } else {
                        $todayStats['newDirectToday']++;
                    }
                }
            }

            if ($expTs > 0 && $expTs <= $now && !$isBasic) {
                $eDay = gmdate('Y-m-d', $expTs + $pktOffset);
                if (isset($dailyBuckets[$eDay])) {
                    $dailyBuckets[$eDay]['expiredCount']++;
                }
                if ($eDay === $todayPkt) {
                    $todayStats['expiredToday']++;
                }
            }

            if ($maxDev > 1) {
                $todayStats['multiDeviceUsersTotal']++;
                if ($hasReseller) {
                    $todayStats['resellerMultiDeviceUsers']++;
                }
                $rObj = $hasReseller ? ($resellersById[$rid] ?? null) : null;
                $rAllows = $rObj ? !empty($rObj['allowMultiDevice']) : true;
                if ($hasReseller && !$rAllows) {
                    $unauthorizedMultiDevUsers++;
                }
                $multiDeviceUsersList[] = [
                    'id' => $uid,
                    'email' => (string)($u['email'] ?? ''),
                    'name' => (string)($u['name'] ?? ''),
                    'plan' => (string)($u['plan'] ?? 'pro'),
                    'status' => $isSuspended ? 'suspended' : ($isActiveNow ? 'active' : 'expired'),
                    'maxDevices' => $maxDev,
                    'activeDevicesCount' => count(Helpers::normalizeActiveDeviceSessions($u)),
                    'resellerId' => $hasReseller ? $rid : null,
                    'resellerName' => $hasReseller ? (string)($rObj['name'] ?? ($u['resellerName'] ?? "Reseller #$rid")) : 'Direct / Admin',
                    'unauthorized' => $hasReseller && !$rAllows,
                ];
            }

            if ($hasReseller && isset($resellerDeviceStats[$rid])) {
                $resellerDeviceStats[$rid]['totalUsers']++;
                if ($isActiveNow) {
                    $resellerDeviceStats[$rid]['activeUsers']++;
                }
                $resellerDeviceStats[$rid]['totalDevicesAllocated'] += $maxDev;
                if ($maxDev > 1) {
                    $resellerDeviceStats[$rid]['multiDeviceUsers']++;
                    $resellerDeviceStats[$rid]['extraDevices'] += ($maxDev - 1);
                }
            }
        }

        foreach ($dailyBuckets as $k => $b) {
            $dailyBuckets[$k]['netChange'] = (int)$b['newUsers'] - (int)$b['expiredCount'];
        }
        $dailyTrend = array_values($dailyBuckets);

        // Live activity & security radar (last 24h rows)
        $activityRows = Helpers::readLiveActivityRows($now - 24 * 3600);
        $cut5m = $now - 300;
        $cut15m = $now - 900;
        $cut60m = $now - 3600;
        $cutIpWindow = $now - ($ipWindowMin * 60);

        $liveUsers5m = [];
        $liveUsers15m = [];
        $liveUsers60m = [];
        $liveUsers24h = [];
        $liveIps15m = [];
        $liveBreakdown15m = ['directPaid' => 0, 'reseller' => 0, 'siteTrial' => 0];
        $liveBreakdownSeen = [];
        $platDesktop5m = [];
        $platDesktop15m = [];
        $platDesktop24h = [];
        $platDesktopVersions = [];
        $platAndroid5m = [];
        $platAndroid15m = [];
        $platAndroid24h = [];
        $platAndroidVersions = [];
        $platExt5m = [];
        $platExt15m = [];
        $platExt24h = [];
        $platExtVersions = [];
        $platScript15m = [];
        $platScript24h = [];
        $fastBurstUsers5m = [];
        $highVol24hUsers = [];

        $byIpWindow = [];
        $byUser24h = [];
        $liveActiveTable = [];

        foreach ($activityRows as $row) {
            $uid = (int)($row['user_id'] ?? 0);
            $ip = trim((string)($row['ip'] ?? ''));
            $lastSeen = (int)($row['last_seen_at'] ?? 0);
            if ($uid <= 0 || $ip === '' || $lastSeen <= 0) {
                continue;
            }
            $uObj = $usersById[$uid] ?? null;
            $email = $uObj ? (string)($uObj['email'] ?? $row['email'] ?? '') : (string)($row['email'] ?? '');
            $plan = $uObj ? (string)($uObj['plan'] ?? $row['plan'] ?? 'basic') : (string)($row['plan'] ?? 'basic');
            $uStatus = $uObj ? strtolower((string)($uObj['status'] ?? 'active')) : 'active';
            if ($uObj && !empty($uObj['isLocked'])) {
                $uStatus = 'suspended';
            }
            $uMaxDev = $uObj ? max(1, (int)($uObj['maxDevices'] ?? 1)) : 1;
            $rid = ($uObj && isset($uObj['resellerId']) && $uObj['resellerId'] !== null)
                ? (int)$uObj['resellerId']
                : (!empty($row['reseller_id']) ? (int)$row['reseller_id'] : null);
            $rName = $rid !== null && isset($resellersById[$rid])
                ? (string)($resellersById[$rid]['name'] ?? '')
                : ((string)($row['reseller_name'] ?? '') ?: ($rid !== null ? "Reseller #$rid" : 'Direct / Admin'));

            $slotsHit = [];
            if (!empty($row['slots_hit_json'])) {
                $dec = json_decode((string)$row['slots_hit_json'], true);
                if (is_array($dec)) {
                    $slotsHit = array_values(array_unique(array_map('intval', $dec)));
                }
            } elseif (is_array($row['slots_hit'] ?? null)) {
                $slotsHit = array_values(array_unique(array_map('intval', $row['slots_hit'])));
            }
            $cookieWinStart = (int)($row['cookie_window_start'] ?? 0);
            $inCookie1hWin = ($cookieWinStart > 0 && ($now - $cookieWinStart) < 3600);
            $slotsHit1h = [];
            if ($inCookie1hWin) {
                if (!empty($row['slots_hit_1h_json'])) {
                    $dec1h = json_decode((string)$row['slots_hit_1h_json'], true);
                    if (is_array($dec1h)) {
                        $slotsHit1h = array_values(array_unique(array_map('intval', $dec1h)));
                    }
                } elseif (is_array($row['slots_hit_1h'] ?? null)) {
                    $slotsHit1h = array_values(array_unique(array_map('intval', $row['slots_hit_1h'])));
                }
            }
            $activeMinToday = ((string)($row['active_day'] ?? '') === $todayPkt)
                ? (int)($row['active_minutes_today'] ?? 0)
                : 0;
            $cookie1h = $inCookie1hWin ? (int)($row['cookie_fetches_1h'] ?? 0) : 0;
            $cookie24h = ((string)($row['active_day'] ?? '') === $todayPkt)
                ? (int)($row['cookie_fetches_24h'] ?? 0)
                : 0;
            $win5mStart = (int)($row['cookie_5m_window_start'] ?? 0);
            $cookie5m = ($win5mStart > 0 && ($now - $win5mStart) < 300)
                ? (int)($row['cookie_fetches_5m'] ?? 0)
                : 0;
            $rapidBurst = $inCookie1hWin ? (int)($row['rapid_burst_hits'] ?? 0) : 0;
            $creditsUsedToday = ((string)($row['active_day'] ?? '') === $todayPkt)
                ? (int)($row['credits_used_today'] ?? 0)
                : 0;
            $etag304Today = ((string)($row['active_day'] ?? '') === $todayPkt)
                ? (int)($row['etag_304_hits'] ?? 0)
                : 0;
            $projectsToday = ((string)($row['active_day'] ?? '') === $todayPkt)
                ? (int)($row['projects_hits'] ?? 0)
                : 0;
            $shadowSlots = [];
            if (((string)($row['active_day'] ?? '') === $todayPkt) && !empty($row['shadow_regrab_json'])) {
                $decSh = json_decode((string)$row['shadow_regrab_json'], true);
                if (is_array($decSh)) {
                    $shadowSlots = array_values(array_unique(array_map('intval', $decSh)));
                }
            }
            $cookieDays = [];
            if (!empty($row['cookie_days_json'])) {
                $decCd = json_decode((string)$row['cookie_days_json'], true);
                if (is_array($decCd)) {
                    $cookieDays = array_values(array_unique(array_map('strval', $decCd)));
                }
            }
            $devId = (string)($row['device_id'] ?? '');
            $extVer = trim((string)($row['ext_version'] ?? ''));
            $extOrigId = trim((string)($row['ext_origin_id'] ?? ''));
            $devicePlat = trim((string)($row['device_platform'] ?? ''));
            $isMobileDev = ($devicePlat !== '' && stripos($devicePlat, 'Mobile') !== false);
            $clientType = trim((string)($row['client_type'] ?? ''));
            $desktopVer = trim((string)($row['desktop_version'] ?? ''));
            // Only demote bogus/legacy desktop rows that lack a real Desktop App version (Electron's bundled flow-mod-ext legitimately carries an internal chrome-extension:// Origin alongside PakFlowDesktop/2.x UA).
            if ($clientType === 'desktop' && ($desktopVer === '' || $desktopVer === '1.0')) {
                $clientType = ($extVer !== '' && $extVer !== '0.0') ? 'extension' : 'web_script';
                $desktopVer = '';
            }
            if ($clientType === '') {
                if (($extVer !== '' && $extVer !== '0.0') || $extOrigId !== '') {
                    $clientType = 'extension';
                } else {
                    $clientType = 'web_script';
                }
            }
            $endpointLast = (string)($row['endpoint_last'] ?? '');

            $liveUsers24h[$uid] = true;
            if ($clientType === 'desktop') {
                $platDesktop24h[$uid] = true;
                $dvKey = $desktopVer !== '' ? ('v' . $desktopVer) : 'v1.0';
                $platDesktopVersions[$dvKey][$uid] = true;
            } elseif ($clientType === 'android') {
                $platAndroid24h[$uid] = true;
                $avKey = $desktopVer !== '' ? ('v' . $desktopVer) : 'v2.0';
                $platAndroidVersions[$avKey][$uid] = true;
            } elseif ($clientType === 'extension') {
                $platExt24h[$uid] = true;
                $evKey = $extVer !== '' ? ('v' . $extVer) : 'unknown';
                $platExtVersions[$evKey][$uid] = true;
            } else {
                $platScript24h[$uid] = true;
            }
            if ($cookie5m >= 8 || $rapidBurst >= 3) {
                $fastBurstUsers5m[$uid] = true;
            }
            if ($cookie24h >= 200) {
                $highVol24hUsers[$uid] = true;
            }
            if ($lastSeen >= $cut60m) {
                $liveUsers60m[$uid] = true;
            }
            if ($lastSeen >= $cut15m) {
                $liveUsers15m[$uid] = true;
                $liveIps15m[$ip] = true;
                if ($clientType === 'desktop') {
                    $platDesktop15m[$uid] = true;
                } elseif ($clientType === 'android') {
                    $platAndroid15m[$uid] = true;
                } elseif ($clientType === 'extension') {
                    $platExt15m[$uid] = true;
                } else {
                    $platScript15m[$uid] = true;
                }
                if (!isset($liveBreakdownSeen[$uid])) {
                    $liveBreakdownSeen[$uid] = true;
                    $plLow = strtolower($plan);
                    if ($rid !== null) {
                        $liveBreakdown15m['reseller']++;
                    } elseif ($plLow === 'demo') {
                        $liveBreakdown15m['siteTrial']++;
                    } else {
                        $liveBreakdown15m['directPaid']++;
                    }
                }
            }
            if ($lastSeen >= $cut5m) {
                $liveUsers5m[$uid] = true;
                if ($clientType === 'desktop') {
                    $platDesktop5m[$uid] = true;
                } elseif ($clientType === 'extension') {
                    $platExt5m[$uid] = true;
                }
            }

            if ($lastSeen >= $cutIpWindow) {
                $entry = [
                    'userId' => $uid,
                    'email' => $email,
                    'plan' => $plan,
                    'status' => $uStatus,
                    'maxDevices' => $uMaxDev,
                    'resellerId' => $rid,
                    'resellerName' => $rName,
                    'ip' => $ip,
                    'deviceId' => $devId,
                    'extVersion' => $extVer,
                    'clientType' => $clientType,
                    'desktopVersion' => $desktopVer,
                    'devicePlatform' => $devicePlat,
                    'isMobile' => $isMobileDev,
                    'activeMinutesToday' => $activeMinToday,
                    'cookieFetches5m' => $cookie5m,
                    'rapidBurstHits' => $rapidBurst,
                    'cookieFetches1h' => $cookie1h,
                    'cookieFetches24h' => $cookie24h,
                    'creditsUsedToday' => $creditsUsedToday,
                    'etag304Hits' => $etag304Today,
                    'projectsHits' => $projectsToday,
                    'shadowRegrabSlots' => $shadowSlots,
                    'cookieDaysCount' => count($cookieDays),
                    'slotsHit' => $slotsHit,
                    'slotsHit1h' => $slotsHit1h,
                    'endpointLast' => $endpointLast,
                    'lastSeenAt' => $lastSeen,
                    'lastSeenAgoSec' => max(0, $now - $lastSeen),
                ];
                if (!isset($byIpWindow[$ip])) {
                    $byIpWindow[$ip] = [];
                }
                if (!isset($byIpWindow[$ip][$uid]) || $byIpWindow[$ip][$uid]['lastSeenAt'] < $lastSeen) {
                    $byIpWindow[$ip][$uid] = $entry;
                }
                if (count($liveActiveTable) < 250) {
                    $liveActiveTable[] = $entry;
                }
            }

            if (!isset($byUser24h[$uid])) {
                $byUser24h[$uid] = [
                    'userId' => $uid,
                    'email' => $email,
                    'plan' => $plan,
                    'status' => $uStatus,
                    'maxDevices' => $uMaxDev,
                    'resellerId' => $rid,
                    'resellerName' => $rName,
                    'ips' => [],
                    'devices' => [],
                    'slotsHit' => [],
                    'slotsHit1h' => [],
                    'shadowRegrab' => [],
                    'cookieDays' => [],
                    'activeMinutesToday' => 0,
                    'cookieFetches5m' => 0,
                    'rapidBurstHits' => 0,
                    'cookieFetches1h' => 0,
                    'cookieFetches24h' => 0,
                    'creditsUsedToday' => 0,
                    'etag304Hits' => 0,
                    'projectsHits' => 0,
                    'lastSeenAt' => 0,
                    'extVersion' => $extVer,
                    'clientType' => $clientType,
                    'desktopVersion' => $desktopVer,
                    'devicePlatform' => $devicePlat,
                    'isMobile' => $isMobileDev,
                ];
            }
            $byUser24h[$uid]['ips'][$ip] = true;
            if ($devId !== '') {
                $byUser24h[$uid]['devices'][$devId] = true;
            }
            foreach ($slotsHit as $sn) {
                $byUser24h[$uid]['slotsHit'][$sn] = true;
            }
            foreach ($slotsHit1h as $sn1) {
                $byUser24h[$uid]['slotsHit1h'][$sn1] = true;
            }
            foreach ($shadowSlots as $shn) {
                $byUser24h[$uid]['shadowRegrab'][$shn] = true;
            }
            foreach ($cookieDays as $cdStr) {
                $byUser24h[$uid]['cookieDays'][$cdStr] = true;
            }
            $byUser24h[$uid]['activeMinutesToday'] += $activeMinToday;
            $byUser24h[$uid]['cookieFetches5m'] += $cookie5m;
            $byUser24h[$uid]['rapidBurstHits'] += $rapidBurst;
            $byUser24h[$uid]['cookieFetches1h'] += $cookie1h;
            $byUser24h[$uid]['cookieFetches24h'] += $cookie24h;
            $byUser24h[$uid]['creditsUsedToday'] += $creditsUsedToday;
            $byUser24h[$uid]['etag304Hits'] += $etag304Today;
            $byUser24h[$uid]['projectsHits'] += $projectsToday;
            if ($lastSeen > $byUser24h[$uid]['lastSeenAt']) {
                $byUser24h[$uid]['lastSeenAt'] = $lastSeen;
                if ($extVer !== '') {
                    $byUser24h[$uid]['extVersion'] = $extVer;
                }
                if ($clientType === 'desktop' || ($clientType === 'extension' && $byUser24h[$uid]['clientType'] !== 'desktop')) {
                    $byUser24h[$uid]['clientType'] = $clientType;
                }
                if ($desktopVer !== '') {
                    $byUser24h[$uid]['desktopVersion'] = $desktopVer;
                }
                if ($devicePlat !== '') {
                    $byUser24h[$uid]['devicePlatform'] = $devicePlat;
                    $byUser24h[$uid]['isMobile'] = $isMobileDev;
                }
            }
        }

        // Build Multi-Account Same-IP Clusters (>= 2 distinct accounts on same IP)
        $multiAccountIps = [];
        $userSharedIpMax = [];
        foreach ($byIpWindow as $ip => $acctMap) {
            if (count($acctMap) < 2) {
                continue;
            }
            $accounts = array_values($acctMap);
            usort($accounts, static fn(array $a, array $b): int => $b['lastSeenAt'] <=> $a['lastSeenAt']);
            $acctCount = count($accounts);
            $devs = [];
            $totC1h = 0;
            $totC24h = 0;
            $maxMin = 0;
            $allSlots = [];
            $activeNotSuspended = 0;
            foreach ($accounts as $acc) {
                if ($acc['deviceId'] !== '') {
                    $devs[$acc['deviceId']] = true;
                }
                $totC1h += (int)$acc['cookieFetches1h'];
                $totC24h += (int)$acc['cookieFetches24h'];
                if ($acc['activeMinutesToday'] > $maxMin) {
                    $maxMin = (int)$acc['activeMinutesToday'];
                }
                foreach ($acc['slotsHit'] as $sn) {
                    $allSlots[$sn] = true;
                }
                if ($acc['status'] !== 'suspended') {
                    $activeNotSuspended++;
                }
                $uKey = (int)$acc['userId'];
                $userSharedIpMax[$uKey] = max($userSharedIpMax[$uKey] ?? 0, $acctCount);
            }
            $slotNums = array_map('intval', array_keys($allSlots));
            sort($slotNums);
            $risk = ($acctCount >= 3 || $totC1h >= 20 || count($slotNums) >= 5) ? 'CRITICAL' : 'WARNING';
            $multiAccountIps[] = [
                'ip' => $ip,
                'accountCount' => $acctCount,
                'activeUnsuspendedCount' => $activeNotSuspended,
                'uniqueDevices' => count($devs),
                'totalCookieFetches1h' => $totC1h,
                'totalCookieFetches24h' => $totC24h,
                'maxActiveMinutesToday' => $maxMin,
                'slotsHit' => $slotNums,
                'riskLevel' => $risk,
                'lastSeenAt' => $accounts[0]['lastSeenAt'] ?? 0,
                'accounts' => $accounts,
            ];
        }
        usort($multiAccountIps, static function (array $a, array $b): int {
            if ($b['accountCount'] !== $a['accountCount']) {
                return $b['accountCount'] <=> $a['accountCount'];
            }
            return $b['totalCookieFetches24h'] <=> $a['totalCookieFetches24h'];
        });

        // Pre-resolve IP Country + ISP + VPS/Proxy flags BEFORE verdict engine so VPS/Proxy feeds directly into stealth scoring!
        $preGeoIps = [];
        foreach ($byUser24h as $aggGeo) {
            foreach (array_keys($aggGeo['ips']) as $gIp) {
                $preGeoIps[] = (string)$gIp;
            }
        }
        foreach ($multiAccountIps as $clGeo) {
            if (!empty($clGeo['ip'])) {
                $preGeoIps[] = (string)$clGeo['ip'];
            }
        }
        $ipCountryMap = Helpers::resolveIpCountries($preGeoIps);
        $defaultCountry = Helpers::formatCountryMeta('');

        // Sequential Server Sweep (#1->#2->#3->#4 with 0 credits) + Live Server Heatmap + /24 Subnet Correlation
        $sweepMeta = Helpers::analyzeRecentSweepAndHeatmap($now);
        $userSweepMap = $sweepMeta['userPatterns'] ?? [];
        $serverHeatmap = $sweepMeta['serverHeatmap'] ?? [];

        // /24 IPv4 subnet cluster correlation (catches proxy-rotating thieves on same subnet!)
        $bySubnet24 = [];
        foreach ($byUser24h as $uidSub => $aggSub) {
            foreach (array_keys($aggSub['ips']) as $sIp) {
                if (filter_var($sIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $oct = explode('.', $sIp);
                    if (count($oct) === 4) {
                        $subKey = $oct[0] . '.' . $oct[1] . '.' . $oct[2] . '.*';
                        $bySubnet24[$subKey][$uidSub] = true;
                    }
                }
            }
        }
        $userSubnetSharedMax = [];
        foreach ($bySubnet24 as $subKey => $uMapSub) {
            $cntSub = count($uMapSub);
            if ($cntSub >= 3) {
                foreach (array_keys($uMapSub) as $uidSub) {
                    $userSubnetSharedMax[$uidSub] = max($userSubnetSharedMax[$uidSub] ?? 1, $cntSub);
                }
            }
        }

        $extOriginIdCounts = [];
        foreach ($activityRows as $rowExtScan) {
            $eoid = strtolower(trim((string)($rowExtScan['ext_origin_id'] ?? '')));
            $euid = (int)($rowExtScan['user_id'] ?? 0);
            if ($eoid !== '' && $euid > 0) {
                $extOriginIdCounts[$eoid][$euid] = true;
            }
        }
        $detectedExtensionIds = [];
        foreach ($extOriginIdCounts as $eoid => $uMapE) {
            $detectedExtensionIds[] = ['id' => $eoid, 'users' => count($uMapE)];
        }
        usort($detectedExtensionIds, static fn(array $a, array $b): int => $b['users'] <=> $a['users']);

        // Compute the highest official published Chrome Extension version dynamically from settings
        // so publishing v2.0, v2.1, v3.0, etc. NEVER falsely flags real users as "Modded Ext"!
        $officialExtCandidates = ['2.0'];
        foreach ([
            $settings['extensions']['flow']['version'] ?? '',
            $settings['windowsApp']['version'] ?? '',
            $settings['minExtVersion'] ?? '',
        ] as $candVer) {
            $cleanCand = ltrim(trim((string)$candVer), 'vV');
            if ($cleanCand !== '' && preg_match('/^\d+(?:\.\d+){1,3}$/', $cleanCand)) {
                $officialExtCandidates[] = $cleanCand;
            }
        }
        $officialExtMaxVer = '2.0';
        foreach ($officialExtCandidates as $candVer) {
            if (version_compare($candVer, $officialExtMaxVer, '>')) {
                $officialExtMaxVer = $candVer;
            }
        }

        // STRICT HIGH-CONFIDENCE VERDICT ENGINE (ZERO FALSE POSITIVES ON REAL USERS!)
        // Normal users switching servers, browsing, using Nano Banana (0 video credits), or using Urban VPN are NEVER called THIEF!
        // Only UNMISTAKABLE bot/script/mass-scraper behavior is flagged as THIEF.
        $userVerdictMap = [];
        $harvesterSuspects = [];
        $confirmedThievesIds = [];
        $suspiciousIds = [];
        $zeroCreditPullersIds = [];
        $stealthThievesIds = [];

        $nanoSlotNumsSet = [];
        foreach (Db::readSlotsByMode('nano_banana') as $ns) {
            $nanoSlotNumsSet[(int)($ns['slotNumber'] ?? 0)] = true;
        }
        // High-confidence tamper / mod / third-party script / raw API script events (last 24h)
        $tamperByUser = Helpers::readTamperEventsByUser(time() - 24 * 3600);
        foreach ($tamperByUser as $tUid => $tInfo) {
            if (!isset($byUser24h[$tUid]) && isset($usersById[$tUid])) {
                $tu = $usersById[$tUid];
                $tRid = !empty($tu['resellerId']) ? (int)$tu['resellerId'] : null;
                $byUser24h[$tUid] = [
                    'userId' => $tUid,
                    'email' => (string)($tu['email'] ?? ''),
                    'plan' => (string)($tu['plan'] ?? 'pro'),
                    'status' => (string)($tu['status'] ?? 'active'),
                    'maxDevices' => max(1, (int)($tu['maxDevices'] ?? 1)),
                    'resellerId' => $tRid,
                    'resellerName' => $tRid ? (string)($resellersById[$tRid]['name'] ?? '') : '',
                    'ips' => $tInfo['latestIp'] !== '' ? [$tInfo['latestIp'] => true] : [],
                    'devices' => [],
                    'slotsHit' => [],
                    'slotsHit1h' => [],
                    'shadowRegrab' => [],
                    'cookieDays' => [],
                    'activeMinutesToday' => 0,
                    'cookieFetches5m' => 0,
                    'rapidBurstHits' => 0,
                    'cookieFetches1h' => 0,
                    'cookieFetches24h' => 0,
                    'creditsUsedToday' => 0,
                    'etag304Hits' => 0,
                    'projectsHits' => 0,
                    'extVersion' => '',
                    'clientType' => 'extension',
                    'desktopVersion' => '',
                    'devicePlatform' => '',
                    'isMobile' => false,
                ];
            }
        }
        foreach ($byUser24h as $uid => $agg) {
            $ipsList = array_keys($agg['ips']);
            $slotsList = array_map('intval', array_keys($agg['slotsHit']));
            sort($slotsList);
            $slots1hList = array_map('intval', array_keys($agg['slotsHit1h'] ?? []));
            sort($slots1hList);
            $shadowList = array_map('intval', array_keys($agg['shadowRegrab'] ?? []));
            sort($shadowList);
            $cookieDaysList = array_keys($agg['cookieDays'] ?? []);
            $cookieDaysCnt = count($cookieDaysList);
            $flowSlots1h = array_values(array_filter($slots1hList, static fn(int $n): bool => $n >= 1 && empty($nanoSlotNumsSet[$n])));
            $flowSlots24h = array_values(array_filter($slotsList, static fn(int $n): bool => $n >= 1 && empty($nanoSlotNumsSet[$n])));
            $slotsCnt = count($slotsList);
            $flow1hCnt = count($flowSlots1h);
            $flow24hCnt = count($flowSlots24h);
            $shadowCnt = count($shadowList);
            $minToday = (int)$agg['activeMinutesToday'];
            $c5m = (int)($agg['cookieFetches5m'] ?? 0);
            $rapidBurst = (int)($agg['rapidBurstHits'] ?? 0);
            $c1h = (int)$agg['cookieFetches1h'];
            $c24h = (int)$agg['cookieFetches24h'];
            $creditsUsed = (int)($agg['creditsUsedToday'] ?? 0);
            $etag304Hits = (int)($agg['etag304Hits'] ?? 0);
            $projectsHits = (int)($agg['projectsHits'] ?? 0);
            $uObjFull = $usersById[$uid] ?? null;
            $uCredRem = $uObjFull ? max(0, (int)($uObjFull['credits'] ?? 0)) : 0;
            $uCredTot = $uObjFull ? max($uCredRem, (int)($uObjFull['creditsTotal'] ?? 0)) : 0;
            $creditsSpentEver = max($creditsUsed, max(0, $uCredTot - $uCredRem));
            $sharedCnt = (int)($userSharedIpMax[$uid] ?? 1);
            $extVer = trim((string)($agg['extVersion'] ?? ''));
            $clientType = (string)($agg['clientType'] ?? '');
            $desktopVer = (string)($agg['desktopVersion'] ?? '');
            $devPlatStr = (string)($agg['devicePlatform'] ?? '');
            $isMobileUser = !empty($agg['isMobile']) || ($devPlatStr !== '' && stripos($devPlatStr, 'Mobile') !== false);
            $isDesktop = ($clientType === 'desktop');
            $isBlankExt = (!$isDesktop && !$isMobileUser && ($extVer === '' || $extVer === '0.0'));
            $isOldUncachedExt = (!$isDesktop && !$isBlankExt && version_compare($extVer, '1.7', '<'));
            $isKnownOfficialVer = in_array($extVer, $officialExtCandidates, true);
            $isModdedExt = (!$isDesktop && !$isBlankExt && !$isKnownOfficialVer && (preg_match('/^\d+\.\d+\.\d+/', $extVer) || version_compare($extVer, $officialExtMaxVer, '>')));
            $ipCnt = count($ipsList);

            // Pure Datacenter VPS detection (DO NOT flag normal VPN / Urban VPN users as thieves!)
            $isVpsIp = false;
            $isProxyIp = false;
            foreach ($ipsList as $uIp) {
                $g = $ipCountryMap[$uIp] ?? null;
                if (is_array($g)) {
                    if (!empty($g['isHosting']) && empty($g['isProxy'])) $isVpsIp = true;
                    if (!empty($g['isProxy'])) $isProxyIp = true;
                }
            }
            $isVpsOrProxy = $isVpsIp;

            $score = 0;
            $reasons = [];
            $verdict = 'NORMAL';
            $verdictLabel = 'Normal';

            $noCreditsToday = ($creditsUsed <= 0);
            $neverSpentCredits = ($creditsSpentEver <= 0 && $creditsUsed <= 0 && $uCredTot > 0);
            $swInfo = $userSweepMap[$uid] ?? ['maxZeroCreditServers' => 0, 'maxSeqSteps' => 0, 'isSequentialSweep' => false];
            $isSeqSweep = !$isMobileUser && !empty($swInfo['isSequentialSweep']) && $neverSpentCredits && $c1h >= 12;
            $maxZeroStreak = (int)($swInfo['maxZeroCreditServers'] ?? 0);

            // HIGH-CONFIDENCE THIEF SIGNALS ONLY (zero false positives on real paying customers & Mobile App users!):
            // 1) No-Ext API Script: direct API pulls without Chrome Extension, Desktop App, or Mobile App/Browser
            $isNoExtScraper = (!$isMobileUser && $isBlankExt && ($c1h >= 10 || $flow1hCnt >= 3 || $c5m >= 5));
            // 2) Fast Bot Burst: 0-credit / blank-ext rapid <8s switches (>=5) or >=20 pulls/5m across 5+ servers;
            //    paying official-ext users who actively spent credits today only trip on extreme bot bursts (>=25 rapid switches)
            $isFastBurstScraper = !$isMobileUser && (
                ($noCreditsToday && (($rapidBurst >= 5) || ($c5m >= 20 && $flow1hCnt >= 5)))
                || ($rapidBurst >= 25)
                || ($isBlankExt && (($rapidBurst >= 5) || ($c5m >= 20 && $flow1hCnt >= 5)))
            );
            // 3) Mass 0-Credit Lifetime Harvester: NEVER spent a single credit EVER AND pulling 6+ Flow servers with >=60 pulls/1h
            $isMassZeroHarvester = (!$isMobileUser && $neverSpentCredits && $flow1hCnt >= 6 && $c1h >= 60);
            // 4) Admin Upload Shadow Grabber: re-grabbed 4+ freshly updated servers within 15m of admin upload with 0 lifetime credits
            $isShadowGrabber = (!$isMobileUser && $shadowCnt >= 4 && $neverSpentCredits);
            // 5) Multi-Server Bot Flood: >=200 pulls/1h across >=4 servers
            $isBot = ($c1h >= 200 && ($flow1hCnt >= 4 || $isBlankExt));
            // 6) Direct Tamper / Modded Extension / Third-Party Script / Raw API Script Proof (100% Zero False Positive!)
            $tamperInfo = $tamperByUser[$uid] ?? null;
            $hasTamperProof = is_array($tamperInfo) && (int)($tamperInfo['count'] ?? 0) > 0;
            // 7) Silent Live-Cookie Stealer: pulls fresh live cookies across 3+ Flow servers (or 2+ days & 2+ servers)
            //    with ZERO credits ever spent AND ZERO Flow projects saved!
            //    For official modern Desktop App (>= 2.0.0), require higher pulls (>= 40/24h across >= 4 servers) so normal users
            //    testing 2-3 servers during Google "high demand" don't trip false positives, while old v1.0.16 / heavy scrapers still get caught!
            $isModernDesktop = ($isDesktop && $desktopVer !== '' && version_compare($desktopVer, '2.0.0', '>='));
            $isSilentLiveStealer = (!$isMobileUser && $neverSpentCredits && $projectsHits === 0 && (
                $isModernDesktop
                    ? (($flow24hCnt >= 4 && $c24h >= 40) || ($cookieDaysCnt >= 2 && $flow24hCnt >= 3 && $c24h >= 30))
                    : (($flow24hCnt >= 3 && $c24h >= 6) || ($cookieDaysCnt >= 2 && $flow24hCnt >= 2 && $c24h >= 5))
            ));

            // Track pure 0-credit heavy pullers (for Watchlist / Filter only — NOT Mobile App & NOT auto-Thief!)
            $isZeroCreditPuller = !$isMobileUser && ($isMassZeroHarvester || $isShadowGrabber || $isSilentLiveStealer || ($neverSpentCredits && $flow1hCnt >= 4 && $c1h >= 25));
            if ($isZeroCreditPuller) {
                $zeroCreditPullersIds[$uid] = true;
            }

            if ($hasTamperProof) {
                $score += 100;
                $tType = (string)($tamperInfo['latestType'] ?? 'TAMPER_DETECTED');
                $tDet = (string)($tamperInfo['latestDetail'] ?? 'Unauthorized client modification detected');
                $tCnt = (int)($tamperInfo['count'] ?? 1);
                $reasons[] = "TAMPER PROOF [{$tType}" . ($tCnt > 1 ? " ×{$tCnt}" : '') . "]: {$tDet}";
            }
            if ($isSilentLiveStealer) {
                $score += 90;
                $reasons[] = "Silent live-cookie stealer: pulled cookies from {$flow24hCnt} servers ({$c24h} pulls/24h · {$cookieDaysCnt}d) with 0 credits ever & 0 Flow projects";
            }

            if ($isNoExtScraper) {
                $score += 95;
                $reasons[] = "No-Extension API script ({$c1h} pulls/1h · {$flow1hCnt} servers)";
            }
            if ($isFastBurstScraper) {
                $score += 92;
                $reasons[] = "Bot speed burst ({$c5m}/5m · {$rapidBurst} rapid <8s switches)";
            }
            if ($isShadowGrabber) {
                $score += 95;
                $reasons[] = "Shadow Grabber: re-pulled {$shadowCnt} servers right after admin upload (0 credits ever)";
            }
            if ($isMassZeroHarvester) {
                $score += 90;
                $reasons[] = "Mass 0-credit harvester ({$c1h}/1h across {$flow1hCnt} servers · 0 credits spent ever)";
            }
            if ($isSeqSweep) {
                $score += 85;
                $reasons[] = "Sequential sweep ({$maxZeroStreak} servers in order · 0 credits ever)";
            }
            if ($isBot) {
                $score += 90;
                $reasons[] = "Bot flood ({$c1h}/1h across {$flow1hCnt} servers)";
            }

            // Soft Watchlist Signals (AMBER only — never falsely branded as Confirmed Thief!)
            $isZeroCreditWatch = (!$isMobileUser && $neverSpentCredits && $noCreditsToday && (($c1h >= 8 && $flow1hCnt >= 2) || ($c24h >= 15 && $flow24hCnt >= 2) || $c24h >= 25));
            if (!$isNoExtScraper && !$isFastBurstScraper && !$isMassZeroHarvester && !$isShadowGrabber && !$isSeqSweep && !$isBot) {
                if ($isZeroCreditWatch) {
                    $score += 55;
                    $reasons[] = "0 credits (0 today, 0 ever) · pulling cookies ({$c1h}/1h · {$c24h}/24h · {$flow24hCnt} srv)";
                }
                if ($isModdedExt) {
                    $score += 45;
                    $reasons[] = "Modified/unofficial ext v{$extVer}";
                }
                if ($sharedCnt >= 2) {
                    $score += 35;
                    $reasons[] = "Shared IP ({$sharedCnt} accounts on same IP)";
                }
                if ($ipCnt >= 4) {
                    $score += 30;
                    $reasons[] = "Switched {$ipCnt} IPs today";
                }
                if ($isOldUncachedExt && $c1h >= 120) {
                    $score += 25;
                    $reasons[] = "Old ext v{$extVer} ({$c1h}/1h) — needs update";
                }
                if ($isVpsIp && $neverSpentCredits && $c1h >= 20) {
                    $score += 30;
                    $reasons[] = "Datacenter VPS IP ({$c1h}/1h · 0 credits ever)";
                }
            }

            $score = min(100, $score);
            $isThief = $hasTamperProof || $isSilentLiveStealer || $isNoExtScraper || $isFastBurstScraper || $isMassZeroHarvester || $isShadowGrabber || $isSeqSweep;
            if ($isShadowGrabber || $isSeqSweep || $isMassZeroHarvester || $isSilentLiveStealer) {
                $stealthThievesIds[$uid] = true;
            }

            if ($isThief || $isBot) {
                $trustGrade = 'F';
                $verdict = $isThief ? 'THIEF' : 'BOT';
                if ($hasTamperProof) {
                    $tTypeTop = (string)($tamperInfo['latestType'] ?? 'TAMPER_DETECTED');
                    $tamperLabelMap = [
                        'UNOFFICIAL_EXT' => 'Modded/Unpacked Ext',
                        'DEV_UNPACKED' => 'Unpacked Dev Ext',
                        'MODDED_CLIENT' => 'Modded App / UI Inject',
                        'THIRD_PARTY_SCRIPT' => '3rd-Party Script',
                        'RAW_API_SCRIPT' => 'Raw API Script',
                        'BOT_AUTOMATION' => 'Automation Bot',
                        'PROTO_FORGERY' => 'Forged Protocol',
                    ];
                    $verdictLabel = $tamperLabelMap[$tTypeTop] ?? 'Tamper Detected';
                } else {
                    $verdictLabel = $isNoExtScraper
                        ? 'No-Ext Script'
                        : ($isFastBurstScraper
                            ? 'Fast Bot'
                            : ($isShadowGrabber
                                ? 'Shadow Grabber'
                                : ($isSilentLiveStealer
                                    ? 'Silent Cookie Stealer'
                                    : ($isMassZeroHarvester
                                        ? '0-Credit Thief'
                                        : ($isSeqSweep ? 'Server Sweep' : 'Bot Flood')))));
                }
                $confirmedThievesIds[$uid] = true;
            } elseif ($score >= 25) {
                $trustGrade = 'C';
                $verdict = 'SUSPICIOUS';
                if ($isZeroCreditWatch) $verdictLabel = '0-Credit Watch';
                elseif ($isModdedExt) $verdictLabel = 'Modded Ext';
                elseif ($sharedCnt >= 2) $verdictLabel = 'Same IP (' . $sharedCnt . ')';
                elseif ($isOldUncachedExt && $c1h >= 120) $verdictLabel = 'Old Ext v' . $extVer;
                else $verdictLabel = 'Watchlist';
                $suspiciousIds[$uid] = true;
            } else {
                $trustGrade = ($creditsUsed > 0 || $creditsSpentEver >= 100 || $isDesktop) ? 'A+' : 'B';
                $verdict = 'NORMAL';
                $verdictLabel = $isDesktop ? 'Desktop' : 'Normal';
            }

            $platDesc = $isDesktop ? ('Desktop v' . ($desktopVer ?: '1.0')) : ($extVer !== '' ? "Ext v{$extVer}" : 'Web');
            $primaryReason = !empty($reasons)
                ? $reasons[0]
                : ($creditsUsed > 0 ? "{$creditsUsed} cr used today · {$platDesc}" : $platDesc);

            $uSnap = ($uObjFull && is_array($uObjFull['suspensionSnapshot'] ?? null)) ? $uObjFull['suspensionSnapshot'] : null;
            $isSuspRow = ($agg['status'] === 'suspended');

            $userVerdictMap[$uid] = [
                'verdict' => $verdict,
                'verdictLabel' => $verdictLabel,
                'verdictReason' => $primaryReason,
                'riskScore' => $score,
                'trustGrade' => $trustGrade,
                'reasons' => $reasons,
                'isTamperModder' => $hasTamperProof,
                'tamperEvents' => $tamperInfo,
                'suspensionSnapshot' => $uSnap,
                'isZeroCreditPuller' => $isZeroCreditPuller,
                'isIdleSafe' => ($flow24hCnt <= 1 && $c1h <= 2),
                'isVpsOrProxy' => $isVpsOrProxy,
                'etag304Hits' => $etag304Hits,
                'projectsHits' => $projectsHits,
                'shadowRegrabCount' => $shadowCnt,
                'cookieDaysCount' => $cookieDaysCnt,
                'creditsRemaining' => $uCredRem,
                'creditsTotal' => $uCredTot,
                'creditsSpentEver' => $creditsSpentEver,
            ];

            if ($verdict !== 'NORMAL' || $isSuspRow) {
                $harvesterSuspects[] = [
                    'userId' => $uid,
                    'email' => $agg['email'],
                    'plan' => $agg['plan'],
                    'status' => $agg['status'],
                    'isSuspended' => $isSuspRow,
                    'isTamperModder' => $hasTamperProof,
                    'tamperEvents' => $tamperInfo,
                    'isZeroCreditPuller' => $isZeroCreditPuller,
                    'isIdleSafe' => ($flow24hCnt <= 1 && $c1h <= 2),
                    'isVpsOrProxy' => $isVpsOrProxy,
                    'trustGrade' => $trustGrade,
                    'etag304Hits' => $etag304Hits,
                    'projectsHits' => $projectsHits,
                    'shadowRegrabCount' => $shadowCnt,
                    'cookieDaysCount' => $cookieDaysCnt,
                    'maxDevices' => $agg['maxDevices'],
                    'resellerId' => $agg['resellerId'],
                    'resellerName' => $agg['resellerName'],
                    'ips' => $ipsList,
                    'ipCount' => $ipCnt,
                    'deviceCount' => count($agg['devices']),
                    'activeMinutesToday' => $minToday,
                    'cookieFetches5m' => $c5m,
                    'rapidBurstHits' => $rapidBurst,
                    'cookieFetches1h' => $c1h,
                    'cookieFetches24h' => $c24h,
                    'creditsUsedToday' => $creditsUsed,
                    'creditsRemaining' => $uCredRem,
                    'creditsTotal' => $uCredTot,
                    'creditsSpentEver' => $creditsSpentEver,
                    'slotsHit' => $slotsList,
                    'slotsHit1h' => $slots1hList,
                    'extVersion' => $extVer,
                    'clientType' => $clientType,
                    'desktopVersion' => $desktopVer,
                    'devicePlatform' => (string)($agg['devicePlatform'] ?? ''),
                    'isMobile' => !empty($agg['isMobile']),
                    'lastSeenAt' => $agg['lastSeenAt'],
                    'lastSeenAgoSec' => max(0, $now - (int)$agg['lastSeenAt']),
                    'riskScore' => $score,
                    'riskLevel' => ($verdict === 'THIEF' || $verdict === 'BOT' || $isSuspRow) ? 'CRITICAL' : ($score >= 45 ? 'HIGH' : 'MEDIUM'),
                    'verdict' => $verdict,
                    'verdictLabel' => $isSuspRow && $verdict === 'NORMAL' ? 'SUSPENDED' : $verdictLabel,
                    'verdictReason' => $primaryReason,
                    'reasons' => $reasons,
                    'suspensionSnapshot' => $uSnap,
                ];
            }
        }

        // Also include ALL suspended users even if they went offline >24h ago so their frozen history ALWAYS stays at the top!
        $suspectIdsSeen = [];
        foreach ($harvesterSuspects as $hs) {
            $suspectIdsSeen[(int)$hs['userId']] = true;
        }
        $liveIdsSeen = [];
        foreach ($liveActiveTable as $lt) {
            $liveIdsSeen[(int)$lt['userId']] = true;
        }

        foreach ($users as $u) {
            if (!is_array($u) || !isset($u['id'])) {
                continue;
            }
            $stLow = strtolower((string)($u['status'] ?? 'active'));
            $isSusp = ($stLow === 'suspended' || !empty($u['isLocked']));
            if (!$isSusp) {
                continue;
            }
            $uid = (int)$u['id'];
            $snap = is_array($u['suspensionSnapshot'] ?? null) ? $u['suspensionSnapshot'] : null;
            $hasRes = isset($u['resellerId']) && $u['resellerId'] !== null && $u['resellerId'] !== '';
            $rid = $hasRes ? (int)$u['resellerId'] : null;
            $rName = $rid !== null && isset($resellersById[$rid])
                ? (string)($resellersById[$rid]['name'] ?? '')
                : ((string)($u['resellerName'] ?? '') ?: ($rid !== null ? "Reseller #$rid" : 'Direct / Admin'));
            $snapC5m = (int)($snap['cookieFetches5m'] ?? 0);
            $snapBurst = (int)($snap['rapidBurstHits'] ?? 0);
            $snapC1h = (int)($snap['cookieFetches1h'] ?? 0);
            $snapC24h = (int)($snap['cookieFetches24h'] ?? 0);
            $snapCredits = (int)($snap['creditsUsedToday'] ?? 0);
            $snapClient = (string)($snap['clientType'] ?? '');
            $snapDeskVer = (string)($snap['desktopVersion'] ?? '');
            $snapSlots = is_array($snap['slotsHit'] ?? null) ? array_values(array_map('intval', $snap['slotsHit'])) : [];
            $snapIps = is_array($snap['ips'] ?? null) ? array_values($snap['ips']) : (!empty($snap['lastIp']) ? [(string)$snap['lastIp']] : []);
            $snapExt = (string)($snap['extVersion'] ?? '');
            $snapMin = (int)($snap['activeMinutesToday'] ?? 0);
            $snapTs = (int)($snap['suspendedAtTs'] ?? (!empty($u['updatedAt']) ? (strtotime((string)$u['updatedAt']) ?: 0) : 0));
            $snapReason = trim((string)($snap['reason'] ?? 'Suspended by admin'));

            if (!isset($suspectIdsSeen[$uid])) {
                $suspectIdsSeen[$uid] = true;
                $harvesterSuspects[] = [
                    'userId' => $uid,
                    'email' => (string)($u['email'] ?? ''),
                    'plan' => (string)($u['plan'] ?? 'pro'),
                    'status' => 'suspended',
                    'isSuspended' => true,
                    'maxDevices' => max(1, (int)($u['maxDevices'] ?? 1)),
                    'resellerId' => $rid,
                    'resellerName' => $rName,
                    'ips' => $snapIps,
                    'ipCount' => count($snapIps),
                    'deviceCount' => 0,
                    'activeMinutesToday' => $snapMin,
                    'cookieFetches5m' => $snapC5m,
                    'rapidBurstHits' => $snapBurst,
                    'cookieFetches1h' => $snapC1h,
                    'cookieFetches24h' => $snapC24h,
                    'creditsUsedToday' => $snapCredits,
                    'slotsHit' => $snapSlots,
                    'slotsHit1h' => $snapSlots,
                    'extVersion' => $snapExt,
                    'clientType' => $snapClient,
                    'desktopVersion' => $snapDeskVer,
                    'lastSeenAt' => $snapTs,
                    'lastSeenAgoSec' => $snapTs > 0 ? max(0, $now - $snapTs) : 0,
                    'riskScore' => 100,
                    'riskLevel' => 'CRITICAL',
                    'verdict' => 'SUSPENDED',
                    'verdictLabel' => 'SUSPENDED',
                    'verdictReason' => $snapReason,
                    'reasons' => [$snapReason],
                    'suspensionSnapshot' => $snap,
                ];
            }
            if (!isset($liveIdsSeen[$uid])) {
                $liveIdsSeen[$uid] = true;
                $liveActiveTable[] = [
                    'userId' => $uid,
                    'email' => (string)($u['email'] ?? ''),
                    'plan' => (string)($u['plan'] ?? 'pro'),
                    'status' => 'suspended',
                    'isSuspended' => true,
                    'maxDevices' => max(1, (int)($u['maxDevices'] ?? 1)),
                    'resellerId' => $rid,
                    'resellerName' => $rName,
                    'ip' => $snapIps[0] ?? '—',
                    'deviceId' => '',
                    'extVersion' => $snapExt,
                    'clientType' => $snapClient,
                    'desktopVersion' => $snapDeskVer,
                    'activeMinutesToday' => $snapMin,
                    'cookieFetches5m' => $snapC5m,
                    'rapidBurstHits' => $snapBurst,
                    'cookieFetches1h' => $snapC1h,
                    'cookieFetches24h' => $snapC24h,
                    'creditsUsedToday' => $snapCredits,
                    'slotsHit' => $snapSlots,
                    'slotsHit1h' => $snapSlots,
                    'endpointLast' => '',
                    'lastSeenAt' => $snapTs,
                    'lastSeenAgoSec' => $snapTs > 0 ? max(0, $now - $snapTs) : 0,
                    'verdict' => 'SUSPENDED',
                    'verdictLabel' => 'SUSPENDED',
                    'verdictReason' => $snapReason,
                    'riskScore' => 100,
                    'suspensionSnapshot' => $snap,
                ];
            }
        }

        // ALWAYS sort Suspended users to the VERY TOP (newest suspended first), then Thieves/Bots, Watchlist, Normal!
        usort($harvesterSuspects, static function (array $a, array $b): int {
            $sa = !empty($a['isSuspended']) || strtolower((string)($a['status'] ?? '')) === 'suspended' ? 1 : 0;
            $sb = !empty($b['isSuspended']) || strtolower((string)($b['status'] ?? '')) === 'suspended' ? 1 : 0;
            if ($sb !== $sa) return $sb <=> $sa;
            if ($sa === 1 && $sb === 1) {
                $ta = (int)($a['suspensionSnapshot']['suspendedAtTs'] ?? ($a['lastSeenAt'] ?? 0));
                $tb = (int)($b['suspensionSnapshot']['suspendedAtTs'] ?? ($b['lastSeenAt'] ?? 0));
                if ($tb !== $ta) return $tb <=> $ta;
            }
            $rank = ['THIEF' => 3, 'BOT' => 3, 'SUSPICIOUS' => 2, 'SUSPENDED' => 2, 'NORMAL' => 1];
            $ra = $rank[$a['verdict'] ?? 'NORMAL'] ?? 1;
            $rb = $rank[$b['verdict'] ?? 'NORMAL'] ?? 1;
            if ($rb !== $ra) return $rb <=> $ra;
            return ((int)$b['riskScore']) <=> ((int)$a['riskScore']);
        });
        $harvesterSuspects = array_slice($harvesterSuspects, 0, 150);

        // Resolve any extra suspended-snapshot IPs not already in $ipCountryMap
        $extraGeoIps = [];
        foreach ($liveActiveTable as $lt) {
            $ipx = (string)($lt['ip'] ?? '');
            if ($ipx !== '' && $ipx !== '—' && !isset($ipCountryMap[$ipx])) {
                $extraGeoIps[] = $ipx;
            }
        }
        foreach ($harvesterSuspects as $hs) {
            $ipx = (string)($hs['ips'][0] ?? '');
            if ($ipx !== '' && $ipx !== '—' && !isset($ipCountryMap[$ipx])) {
                $extraGeoIps[] = $ipx;
            }
        }
        if (!empty($extraGeoIps)) {
            $ipCountryMap = array_merge($ipCountryMap, Helpers::resolveIpCountries($extraGeoIps));
        }

        $globalFlAt = (int)($settings['globalForceLogoutAt'] ?? 0);
        foreach ($harvesterSuspects as $hi => $hs) {
            $firstIp = (string)($hs['ips'][0] ?? '');
            $harvesterSuspects[$hi]['country'] = ($firstIp !== '' && isset($ipCountryMap[$firstIp])) ? $ipCountryMap[$firstIp] : $defaultCountry;
            $uForLo = $usersById[(int)($hs['userId'] ?? 0)] ?? null;
            $fLoAt = max($uForLo ? (int)($uForLo['forcedLogoutAt'] ?? 0) : 0, $globalFlAt);
            $lLogTs = $uForLo ? ((int)($uForLo['lastLoginTs'] ?? 0) ?: (!empty($uForLo['lastLoginAt']) ? (strtotime((string)$uForLo['lastLoginAt']) ?: 0) : 0)) : 0;
            $harvesterSuspects[$hi]['forcedLogoutAt'] = $fLoAt;
            $harvesterSuspects[$hi]['forcedLogoutCount'] = $uForLo ? (int)($uForLo['forcedLogoutCount'] ?? 0) : 0;
            $harvesterSuspects[$hi]['lastLoginTs'] = $lLogTs;
            $harvesterSuspects[$hi]['reloggedAfterLogout'] = ($fLoAt > 0 && ($now - $fLoAt) <= 86400 && $lLogTs > $fLoAt);
            $harvesterSuspects[$hi]['waitingAfterLogout'] = ($fLoAt > 0 && ($now - $fLoAt) <= 86400 && $lLogTs <= $fLoAt);
        }

        // Enrich liveActiveTable & multiAccountIps with exact verdicts + suspensionSnapshot + credits + country + force-logout tracking
        foreach ($liveActiveTable as $li => $lt) {
            $ltIp = (string)($lt['ip'] ?? '');
            $liveActiveTable[$li]['country'] = ($ltIp !== '' && isset($ipCountryMap[$ltIp])) ? $ipCountryMap[$ltIp] : $defaultCountry;
            $uObjL = $usersById[(int)$lt['userId']] ?? null;
            $fLoAt = max($uObjL ? (int)($uObjL['forcedLogoutAt'] ?? 0) : 0, $globalFlAt);
            $lLogTs = $uObjL ? ((int)($uObjL['lastLoginTs'] ?? 0) ?: (!empty($uObjL['lastLoginAt']) ? (strtotime((string)$uObjL['lastLoginAt']) ?: 0) : 0)) : 0;
            $liveActiveTable[$li]['forcedLogoutAt'] = $fLoAt;
            $liveActiveTable[$li]['forcedLogoutCount'] = $uObjL ? (int)($uObjL['forcedLogoutCount'] ?? 0) : 0;
            $liveActiveTable[$li]['lastLoginTs'] = $lLogTs;
            $liveActiveTable[$li]['reloggedAfterLogout'] = ($fLoAt > 0 && ($now - $fLoAt) <= 86400 && $lLogTs > $fLoAt);
            $liveActiveTable[$li]['waitingAfterLogout'] = ($fLoAt > 0 && ($now - $fLoAt) <= 86400 && $lLogTs <= $fLoAt);
            $vInfo = $userVerdictMap[(int)$lt['userId']] ?? null;
            if (!isset($lt['verdict'])) {
                $vUse = $vInfo ?? [
                    'verdict' => 'NORMAL', 'verdictLabel' => 'NORMAL USER', 'verdictReason' => 'Normal activity', 'riskScore' => 0, 'reasons' => [], 'suspensionSnapshot' => null,
                    'isZeroCreditPuller' => false, 'creditsRemaining' => 0, 'creditsTotal' => 0, 'creditsSpentEver' => 0,
                ];
                $liveActiveTable[$li]['verdict'] = $vUse['verdict'];
                $liveActiveTable[$li]['verdictLabel'] = $vUse['verdictLabel'];
                $liveActiveTable[$li]['verdictReason'] = $vUse['verdictReason'];
                $liveActiveTable[$li]['riskScore'] = $vUse['riskScore'];
                $liveActiveTable[$li]['trustGrade'] = (string)($vUse['trustGrade'] ?? 'B');
                $liveActiveTable[$li]['suspensionSnapshot'] = $vUse['suspensionSnapshot'];
                $liveActiveTable[$li]['isSuspended'] = (strtolower((string)($lt['status'] ?? '')) === 'suspended');
                $liveActiveTable[$li]['isZeroCreditPuller'] = !empty($vUse['isZeroCreditPuller']);
                $liveActiveTable[$li]['creditsRemaining'] = (int)($vUse['creditsRemaining'] ?? 0);
                $liveActiveTable[$li]['creditsTotal'] = (int)($vUse['creditsTotal'] ?? 0);
                $liveActiveTable[$li]['creditsSpentEver'] = (int)($vUse['creditsSpentEver'] ?? 0);
            } else {
                $remL = $uObjL ? max(0, (int)($uObjL['credits'] ?? 0)) : 0;
                $totL = $uObjL ? max($remL, (int)($uObjL['creditsTotal'] ?? 0)) : 0;
                $liveActiveTable[$li]['isZeroCreditPuller'] = !empty($vInfo['isZeroCreditPuller']);
                $liveActiveTable[$li]['creditsRemaining'] = $remL;
                $liveActiveTable[$li]['creditsTotal'] = $totL;
                $liveActiveTable[$li]['creditsSpentEver'] = max(0, $totL - $remL);
            }
            $uCdUntilL = $uObjL ? (int)($uObjL['cooldownUntilTs'] ?? 0) : 0;
            $uCdRemL = $uCdUntilL > $now ? ($uCdUntilL - $now) : 0;
            $liveActiveTable[$li]['cooldownUntilTs'] = $uCdRemL > 0 ? $uCdUntilL : 0;
            $liveActiveTable[$li]['cooldownRemainingSec'] = $uCdRemL;
            $liveActiveTable[$li]['cooldownActive'] = $uCdRemL > 0;
            $liveActiveTable[$li]['cooldownMinutes'] = $uCdRemL > 0 ? (int)($uObjL['cooldownMinutes'] ?? 0) : 0;
            $liveActiveTable[$li]['cooldownReason'] = $uCdRemL > 0 ? (string)($uObjL['cooldownReason'] ?? '') : '';
        }
        // Ensure any non-suspended user currently on a manual cooldown appears in Monitor even if offline
        $activeUserCooldownsCount = 0;
        foreach ($users as $uCd) {
            if (!is_array($uCd) || !isset($uCd['id'])) {
                continue;
            }
            $uCdUntil = (int)($uCd['cooldownUntilTs'] ?? 0);
            if ($uCdUntil <= $now) {
                continue;
            }
            $stCd = strtolower((string)($uCd['status'] ?? 'active'));
            if ($stCd === 'suspended' || !empty($uCd['isLocked'])) {
                continue;
            }
            $activeUserCooldownsCount++;
            $cdUid = (int)$uCd['id'];
            if (!isset($liveIdsSeen[$cdUid])) {
                $liveIdsSeen[$cdUid] = true;
                $hasResCd = isset($uCd['resellerId']) && $uCd['resellerId'] !== null && $uCd['resellerId'] !== '';
                $ridCd = $hasResCd ? (int)$uCd['resellerId'] : null;
                $rNameCd = $ridCd !== null && isset($resellersById[$ridCd])
                    ? (string)($resellersById[$ridCd]['name'] ?? '')
                    : ((string)($uCd['resellerName'] ?? '') ?: ($ridCd !== null ? "Reseller #$ridCd" : 'Direct / Admin'));
                $cdIp = trim((string)($uCd['lastLoginIp'] ?? ''));
                $cdRem = max(0, $uCdUntil - $now);
                $cdCredRem = max(0, (int)($uCd['credits'] ?? 0));
                $cdCredTot = max($cdCredRem, (int)($uCd['creditsTotal'] ?? 0));
                $liveActiveTable[] = [
                    'userId' => $cdUid,
                    'email' => (string)($uCd['email'] ?? ''),
                    'plan' => (string)($uCd['plan'] ?? 'pro'),
                    'status' => $stCd,
                    'isSuspended' => false,
                    'maxDevices' => max(1, (int)($uCd['maxDevices'] ?? 1)),
                    'resellerId' => $ridCd,
                    'resellerName' => $rNameCd,
                    'ip' => $cdIp !== '' ? $cdIp : '—',
                    'country' => ($cdIp !== '' && isset($ipCountryMap[$cdIp])) ? $ipCountryMap[$cdIp] : $defaultCountry,
                    'ipCount' => $cdIp !== '' ? 1 : 0,
                    'cookieFetches1h' => 0,
                    'cookieFetches24h' => 0,
                    'creditsUsedToday' => 0,
                    'creditsRemaining' => $cdCredRem,
                    'creditsTotal' => $cdCredTot,
                    'creditsSpentEver' => max(0, $cdCredTot - $cdCredRem),
                    'slotsHit' => [],
                    'extVersion' => '',
                    'clientType' => '',
                    'desktopVersion' => '',
                    'devicePlatform' => '',
                    'isMobile' => false,
                    'lastSeenAt' => (int)($uCd['cooldownSetAt'] ?? $now),
                    'lastSeenAgoSec' => max(0, $now - (int)($uCd['cooldownSetAt'] ?? $now)),
                    'verdict' => 'SUSPICIOUS',
                    'verdictLabel' => 'COOLDOWN',
                    'verdictReason' => (string)($uCd['cooldownReason'] ?? 'Manual cooldown active'),
                    'riskScore' => 25,
                    'trustGrade' => 'C',
                    'cooldownUntilTs' => $uCdUntil,
                    'cooldownRemainingSec' => $cdRem,
                    'cooldownActive' => true,
                    'cooldownMinutes' => (int)($uCd['cooldownMinutes'] ?? 0),
                    'cooldownReason' => (string)($uCd['cooldownReason'] ?? ''),
                ];
            }
        }
        foreach ($harvesterSuspects as $hi => $hsItem) {
            $hUid = (int)($hsItem['userId'] ?? 0);
            $uObjH = $usersById[$hUid] ?? null;
            $hCdUntil = $uObjH ? (int)($uObjH['cooldownUntilTs'] ?? 0) : 0;
            $hCdRem = $hCdUntil > $now ? ($hCdUntil - $now) : 0;
            $harvesterSuspects[$hi]['cooldownUntilTs'] = $hCdRem > 0 ? $hCdUntil : 0;
            $harvesterSuspects[$hi]['cooldownRemainingSec'] = $hCdRem;
            $harvesterSuspects[$hi]['cooldownActive'] = $hCdRem > 0;
            $harvesterSuspects[$hi]['cooldownMinutes'] = $hCdRem > 0 ? (int)($uObjH['cooldownMinutes'] ?? 0) : 0;
            $harvesterSuspects[$hi]['cooldownReason'] = $hCdRem > 0 ? (string)($uObjH['cooldownReason'] ?? '') : '';
        }
        usort($liveActiveTable, static function (array $a, array $b): int {
            $sa = !empty($a['isSuspended']) || strtolower((string)($a['status'] ?? '')) === 'suspended' ? 1 : 0;
            $sb = !empty($b['isSuspended']) || strtolower((string)($b['status'] ?? '')) === 'suspended' ? 1 : 0;
            if ($sb !== $sa) return $sb <=> $sa;
            return ((int)($b['lastSeenAt'] ?? 0)) <=> ((int)($a['lastSeenAt'] ?? 0));
        });
        foreach ($multiAccountIps as $ci => $cl) {
            $clIp = (string)($cl['ip'] ?? '');
            $multiAccountIps[$ci]['country'] = ($clIp !== '' && isset($ipCountryMap[$clIp])) ? $ipCountryMap[$clIp] : $defaultCountry;
            foreach ($cl['accounts'] as $ai => $acc) {
                $vInfo = $userVerdictMap[(int)$acc['userId']] ?? [
                    'verdict' => 'SUSPICIOUS', 'verdictLabel' => 'SAME IP', 'verdictReason' => 'Shared IP', 'riskScore' => 30, 'reasons' => [],
                ];
                $multiAccountIps[$ci]['accounts'][$ai]['verdict'] = $vInfo['verdict'];
                $multiAccountIps[$ci]['accounts'][$ai]['verdictLabel'] = $vInfo['verdictLabel'];
                $multiAccountIps[$ci]['accounts'][$ai]['verdictReason'] = $vInfo['verdictReason'];
            }
        }

        $resellerAuditList = array_values($resellerDeviceStats);
        usort($resellerAuditList, static function (array $a, array $b): int {
            if ($b['multiDeviceUsers'] !== $a['multiDeviceUsers']) {
                return $b['multiDeviceUsers'] <=> $a['multiDeviceUsers'];
            }
            return $b['totalDevicesAllocated'] <=> $a['totalDevicesAllocated'];
        });

        $desktopVerCounts = [];
        foreach ($platDesktopVersions as $verK => $uMap) {
            $desktopVerCounts[$verK] = count($uMap);
        }
        arsort($desktopVerCounts);
        $androidVerCounts = [];
        foreach ($platAndroidVersions as $verK => $uMap) {
            $androidVerCounts[$verK] = count($uMap);
        }
        arsort($androidVerCounts);
        $extVerCounts = [];
        foreach ($platExtVersions as $verK => $uMap) {
            $extVerCounts[$verK] = count($uMap);
        }
        arsort($extVerCounts);

        // Build 3 CLEAN, SEPARATED lists so Suspended, Active Suspects, and Live Online Users NEVER mix up!
        $activeSuspects = [];
        $suspendedHistory = [];
        $suspSeenIds = [];
        foreach ($harvesterSuspects as $hs) {
            $isS = !empty($hs['isSuspended']) || strtolower((string)($hs['status'] ?? '')) === 'suspended';
            if ($isS) {
                $uidS = (int)($hs['userId'] ?? 0);
                if (!isset($suspSeenIds[$uidS])) {
                    $suspSeenIds[$uidS] = true;
                    $suspendedHistory[] = $hs;
                }
            } else {
                $activeSuspects[] = $hs;
            }
        }
        $liveOnlineOnly = [];
        foreach ($liveActiveTable as $lt) {
            $isS = !empty($lt['isSuspended']) || strtolower((string)($lt['status'] ?? '')) === 'suspended';
            if (!$isS) {
                $liveOnlineOnly[] = $lt;
            }
        }
        usort($activeSuspects, static function (array $a, array $b): int {
            if ((int)($b['riskScore'] ?? 0) !== (int)($a['riskScore'] ?? 0)) {
                return (int)($b['riskScore'] ?? 0) <=> (int)($a['riskScore'] ?? 0);
            }
            return (int)($b['cookieFetches24h'] ?? 0) <=> (int)($a['cookieFetches24h'] ?? 0);
        });
        usort($suspendedHistory, static function (array $a, array $b): int {
            $ta = (int)($a['suspensionSnapshot']['suspendedAtTs'] ?? ($a['lastSeenAt'] ?? 0));
            $tb = (int)($b['suspensionSnapshot']['suspendedAtTs'] ?? ($b['lastSeenAt'] ?? 0));
            return $tb <=> $ta;
        });

        $rawCd = is_array($settings['forceLogoutCooldown'] ?? null) ? $settings['forceLogoutCooldown'] : null;
        $cdUntilTs = $rawCd ? (int)($rawCd['untilTs'] ?? 0) : 0;
        $cdRemSec = $cdUntilTs > $now ? ($cdUntilTs - $now) : 0;
        $cooldownOut = [
            'active' => $cdRemSec > 0,
            'remainingSec' => $cdRemSec,
            'untilTs' => $cdUntilTs,
            'startedAt' => $rawCd ? (int)($rawCd['startedAt'] ?? 0) : 0,
            'minutes' => $rawCd ? (int)($rawCd['minutes'] ?? 0) : 0,
            'scope' => $rawCd ? (string)($rawCd['scope'] ?? 'all') : 'all',
            'affectedCount' => $rawCd ? (int)($rawCd['affectedCount'] ?? 0) : 0,
            'lastGlobalLogoutAt' => $globalFlAt,
        ];

        // Real-Time CCTV Global Live Feed (last 80 events across ALL users!)
        $rawGlobalEvents = Helpers::readGlobalActivityEvents(80, $now - 24 * 3600);
        $cctvIpsMissing = [];
        foreach ($rawGlobalEvents as $ge) {
            $gIp = trim((string)($ge['ip'] ?? ''));
            if ($gIp !== '' && !isset($ipCountryMap[$gIp])) {
                $cctvIpsMissing[] = $gIp;
            }
        }
        if (!empty($cctvIpsMissing)) {
            $ipCountryMap = array_merge($ipCountryMap, Helpers::resolveIpCountries($cctvIpsMissing));
        }
        $liveCctvEvents = [];
        foreach ($rawGlobalEvents as $ge) {
            $eUid = (int)($ge['user_id'] ?? 0);
            $uObjE = $usersById[$eUid] ?? null;
            $eIp = trim((string)($ge['ip'] ?? ''));
            $eTs = (int)($ge['created_at'] ?? 0);
            $vE = $userVerdictMap[$eUid] ?? null;
            $liveCctvEvents[] = [
                'userId' => $eUid,
                'email' => $uObjE ? (string)($uObjE['email'] ?? "User #$eUid") : "User #$eUid",
                'plan' => $uObjE ? (string)($uObjE['plan'] ?? 'pro') : '',
                'isSuspended' => $uObjE ? (strtolower((string)($uObjE['status'] ?? 'active')) === 'suspended' || !empty($uObjE['isLocked'])) : false,
                'trustGrade' => $vE ? (string)($vE['trustGrade'] ?? 'B') : 'B',
                'creditsUsedToday' => (int)($byUser24h[$eUid]['creditsUsedToday'] ?? 0),
                'type' => (string)($ge['event_type'] ?? ''),
                'detail' => (string)($ge['detail'] ?? ''),
                'ip' => $eIp,
                'country' => ($eIp !== '' && isset($ipCountryMap[$eIp])) ? $ipCountryMap[$eIp] : $defaultCountry,
                'extVersion' => (string)($ge['ext_version'] ?? ''),
                'clientType' => (string)($ge['client_type'] ?? ''),
                'slotNumber' => (int)($ge['slot_number'] ?? 0),
                'createdAt' => $eTs,
                'agoSec' => $eTs > 0 ? max(0, $now - $eTs) : 0,
            ];
        }

        Http::json([
            'success' => true,
            'generatedAt' => $now,
            'windowMinutes' => $ipWindowMin,
            'daysWindow' => $daysWindow,
            'forceLogoutCooldown' => $cooldownOut,
            'activeUserCooldownsCount' => $activeUserCooldownsCount,
            'serverHeatmap' => $serverHeatmap,
            'liveCctvEvents' => $liveCctvEvents,
            'detectedExtensionIds' => $detectedExtensionIds,
            'officialExtVersion' => $officialExtMaxVer,
            'latestMobileAppVersion' => ltrim(trim((string)($settings['mobileApp']['version'] ?? '2.7')), 'vV') ?: '2.7',
            'mobileAppForceUpdate' => !empty($settings['mobileApp']['forceUpdate']),
            'live' => [
                'online5m' => count($liveUsers5m),
                'online15m' => count($liveUsers15m),
                'online60m' => count($liveUsers60m),
                'active24h' => count($liveUsers24h),
                'uniqueIps15m' => count($liveIps15m),
                'breakdown15m' => $liveBreakdown15m,
                'sameIpClusterCount' => count($multiAccountIps),
                'harvesterSuspectCount' => count($harvesterSuspects),
                'activeSuspectsCount' => count($activeSuspects),
                'suspendedCount' => count($suspendedHistory),
                'liveOnlineOnlyCount' => count($liveOnlineOnly),
                'confirmedThievesCount' => count($confirmedThievesIds),
                'stealthThievesCount' => count($stealthThievesIds),
                'zeroCreditPullersCount' => count($zeroCreditPullersIds),
                'suspiciousCount' => count($suspiciousIds),
                'fastBurstUsers5m' => count($fastBurstUsers5m),
                'highVol24hCount' => count($highVol24hUsers),
                'platforms' => [
                    'desktopOnline5m' => count($platDesktop5m),
                    'desktopOnline15m' => count($platDesktop15m),
                    'desktopActive24h' => count($platDesktop24h),
                    'desktopVersions' => $desktopVerCounts,
                    'androidOnline5m' => count($platAndroid5m),
                    'androidOnline15m' => count($platAndroid15m),
                    'androidActive24h' => count($platAndroid24h),
                    'androidVersions' => $androidVerCounts,
                    'extensionOnline5m' => count($platExt5m),
                    'extensionOnline15m' => count($platExt15m),
                    'extensionActive24h' => count($platExt24h),
                    'extensionVersions' => $extVerCounts,
                    'scriptOnline15m' => count($platScript15m),
                    'scriptActive24h' => count($platScript24h),
                ],
            ],
            'today' => $todayStats,
            'dailyTrend' => $dailyTrend,
            'activeSuspects' => $activeSuspects,
            'liveOnlineUsers' => $liveOnlineOnly,
            'suspendedHistory' => $suspendedHistory,
            'liveActiveUsers' => $liveActiveTable,
            'multiAccountIps' => $multiAccountIps,
            'harvesterSuspects' => $harvesterSuspects,
            'resellerDeviceAudit' => $resellerAuditList,
            'unauthorizedMultiDevUsersCount' => $unauthorizedMultiDevUsers,
            'multiDeviceUsersList' => $multiDeviceUsersList,
            'accessPolicy' => $accessPolicy,
        ]);
    }

    private static function captureUserSuspensionSnapshot(int $userId, string $reason = ''): array
    {
        $now = time();
        $pktOffset = 5 * 3600;
        $todayPkt = gmdate('Y-m-d', $now + $pktOffset);
        $rows = Helpers::readLiveActivityRows($now - 24 * 3600);
        $ips = [];
        $slots = [];
        $c5m = 0;
        $rapidBurst = 0;
        $c1h = 0;
        $c24h = 0;
        $creditsUsed = 0;
        $minToday = 0;
        $extVer = '';
        $clientType = '';
        $desktopVer = '';
        $lastSeen = 0;
        foreach ($rows as $row) {
            if ((int)($row['user_id'] ?? 0) !== $userId) {
                continue;
            }
            $ip = trim((string)($row['ip'] ?? ''));
            if ($ip !== '') {
                $ips[$ip] = true;
            }
            $ls = (int)($row['last_seen_at'] ?? 0);
            if ($ls > $lastSeen) {
                $lastSeen = $ls;
                if (!empty($row['ext_version'])) {
                    $extVer = trim((string)$row['ext_version']);
                }
                if (!empty($row['client_type'])) {
                    $clientType = trim((string)$row['client_type']);
                }
                if (!empty($row['desktop_version'])) {
                    $desktopVer = trim((string)$row['desktop_version']);
                }
            }
            $slotsHit = [];
            if (!empty($row['slots_hit_json'])) {
                $dec = json_decode((string)$row['slots_hit_json'], true);
                if (is_array($dec)) {
                    $slotsHit = $dec;
                }
            } elseif (is_array($row['slots_hit'] ?? null)) {
                $slotsHit = $row['slots_hit'];
            }
            foreach ($slotsHit as $sn) {
                $snInt = (int)$sn;
                if ($snInt > 0) {
                    $slots[$snInt] = true;
                }
            }
            $c5Win = (int)($row['cookie_5m_window_start'] ?? 0);
            if ($c5Win > 0 && ($now - $c5Win) < 300) {
                $c5m += (int)($row['cookie_fetches_5m'] ?? 0);
            }
            $cWin = (int)($row['cookie_window_start'] ?? 0);
            if ($cWin > 0 && ($now - $cWin) < 3600) {
                $c1h += (int)($row['cookie_fetches_1h'] ?? 0);
                $rapidBurst += (int)($row['rapid_burst_hits'] ?? 0);
            }
            if ((string)($row['active_day'] ?? '') === $todayPkt) {
                $c24h += (int)($row['cookie_fetches_24h'] ?? 0);
                $minToday += (int)($row['active_minutes_today'] ?? 0);
                $creditsUsed += (int)($row['credits_used_today'] ?? 0);
            }
        }
        $slotList = array_map('intval', array_keys($slots));
        sort($slotList);
        $ipList = array_keys($ips);
        $cleanReason = trim($reason) !== ''
            ? mb_substr(trim($reason), 0, 220)
            : ($c1h > 0
                ? "Suspended at {$c5m}/5m · {$c1h}/1h · {$c24h}/24h · " . count($slotList) . ' server(s)'
                : 'Suspended by admin');
        return [
            'suspendedAt' => Db::isoNow(),
            'suspendedAtTs' => $now,
            'cookieFetches5m' => $c5m,
            'rapidBurstHits' => $rapidBurst,
            'cookieFetches1h' => $c1h,
            'cookieFetches24h' => $c24h,
            'creditsUsedToday' => $creditsUsed,
            'slotsHit' => $slotList,
            'slotsCount' => count($slotList),
            'activeMinutesToday' => $minToday,
            'ips' => $ipList,
            'lastIp' => $ipList[0] ?? '',
            'extVersion' => $extVer,
            'clientType' => $clientType,
            'desktopVersion' => $desktopVer,
            'reason' => $cleanReason,
        ];
    }

    private static function adminReportsSuspendUser(): void
    {
        $body = Http::body();
        $userId = isset($body['userId']) ? (int)$body['userId'] : 0;
        if ($userId <= 0) {
            Http::json(['success' => false, 'error' => 'Valid userId is required.'], 400);
        }
        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $idx = -1;
        if ($useMysqlFast) {
            $user = Db::findUserByIdMysql($userId);
        } else {
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            $user = $idx >= 0 ? $users[$idx] : null;
        }
        if (!$user) {
            Http::json(['success' => false, 'error' => 'User not found.'], 404);
        }
        $action = strtolower(trim((string)($body['action'] ?? 'suspend')));
        if ($action === 'unsuspend') {
            $user['status'] = 'active';
            $user['isLocked'] = false;
            $user['lockReason'] = null;
            $user['suspendedBy'] = null;
        } else {
            $reason = trim((string)($body['reason'] ?? ''));
            $snap = self::captureUserSuspensionSnapshot($userId, $reason);
            $user['status'] = 'suspended';
            $user['isLocked'] = true;
            $user['suspendedBy'] = 'admin';
            $user['lockReason'] = $snap['reason'] ?? 'Suspended by Admin';
            $user['sessionVersion'] = ((int)($user['sessionVersion'] ?? 1)) + 1;
            $user['activeDeviceSessions'] = [];
            $user['suspensionSnapshot'] = $snap;
            $hist = is_array($user['suspensionHistory'] ?? null) ? $user['suspensionHistory'] : [];
            array_unshift($hist, $snap);
            $user['suspensionHistory'] = array_slice($hist, 0, 5);
        }
        $user['updatedAt'] = Db::isoNow();
        if ($useMysqlFast) {
            Db::upsertSingleUser($user);
        } else {
            $users[$idx] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }
        if ($action !== 'unsuspend') {
            Helpers::purgeActiveClientSessionsForUser($user['id'], (string)($user['email'] ?? ''));
            Helpers::recordUserActivityEvent(
                $userId,
                'SUSPENDED',
                'Suspended by Admin: ' . ($user['suspensionSnapshot']['reason'] ?? 'Security policy'),
                ['ip' => (string)($user['suspensionSnapshot']['lastIp'] ?? ''), 'clientType' => 'admin']
            );
        } else {
            Helpers::recordUserActivityEvent(
                $userId,
                'UNSUSPENDED',
                'Re-activated (unsuspended) by Admin',
                ['ip' => '', 'clientType' => 'admin']
            );
        }
        Http::json([
            'success' => true,
            'message' => $action === 'unsuspend'
                ? "Account {$user['email']} re-activated."
                : "Account {$user['email']} suspended & history snapshot saved ({$user['suspensionSnapshot']['cookieFetches1h']} pulls/hr).",
            'userId' => $userId,
            'status' => $user['status'],
            'suspensionSnapshot' => $user['suspensionSnapshot'] ?? null,
        ]);
    }

    private static function adminReportsForceLogout(): void
    {
        $body = Http::body();
        $userId = isset($body['userId']) ? (int)$body['userId'] : 0;
        if ($userId <= 0) {
            Http::json(['success' => false, 'error' => 'Valid userId is required.'], 400);
        }
        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $idx = -1;
        if ($useMysqlFast) {
            $user = Db::findUserByIdMysql($userId);
        } else {
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            $user = $idx >= 0 ? $users[$idx] : null;
        }
        if (!$user) {
            Http::json(['success' => false, 'error' => 'User not found.'], 404);
        }
        $nextVer = ((int)($user['sessionVersion'] ?? 1)) + 1;
        $user['sessionVersion'] = $nextVer;
        $user['resetSessionFloor'] = $nextVer;
        $user['singleDeviceEnforced'] = true;
        $user['sessionLoggedOut'] = true;
        $user['activeDeviceSessions'] = [];
        $user['forcedLogoutAt'] = time();
        $user['forcedLogoutCount'] = ((int)($user['forcedLogoutCount'] ?? 0)) + 1;
        $user['updatedAt'] = Db::isoNow();
        if ($useMysqlFast) {
            Db::upsertSingleUser($user);
        } else {
            $users[$idx] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }
        Helpers::purgeActiveClientSessionsForUser($user['id'], (string)($user['email'] ?? ''));
        Helpers::recordUserActivityEvent(
            $userId,
            'FORCE_LOGOUT',
            'Force logged out by Admin from all devices (Chrome, Desktop & Portal)',
            ['ip' => '', 'clientType' => 'admin']
        );
        Http::json([
            'success' => true,
            'message' => "Force logged out {$user['email']} from all devices (Chrome, Desktop & Portal). Watch Monitor to see when they log back in!",
            'forcedLogoutAt' => $user['forcedLogoutAt'],
        ]);
    }

    private static function adminReportsForceLogoutAll(): void
    {
        $body = Http::body();
        $scope = strtolower(trim((string)($body['scope'] ?? 'all')));
        if (!in_array($scope, ['all', 'active24h', 'suspects', 'zero_credit', 'extension', 'selected'], true)) {
            $scope = 'all';
        }
        $cooldownMinutes = max(0, min(240, (int)($body['cooldownMinutes'] ?? 0)));
        $suspectIdsInput = is_array($body['userIds'] ?? null) ? array_values(array_unique(array_filter(array_map('intval', $body['userIds'])))) : [];
        $now = time();
        $affectedCount = 0;

        $settings = Db::readSettings();
        $useMysqlFast = \App\Database::isEnabled();

        if ($scope === 'all') {
            // Instant O(1) global revocation across EVERY Chrome Extension, Desktop App, Web Portal & API token!
            $settings['globalForceLogoutAt'] = $now;
            if ($useMysqlFast) {
                try {
                    $pdo = \App\Database::pdo();
                    $stmt = $pdo->prepare('UPDATE users SET session_version = COALESCE(session_version, 1) + 1, active_device_id = NULL, updated_at = ?');
                    $stmt->execute([Db::isoNow()]);
                    $affectedCount = (int)$stmt->rowCount();
                    try {
                        $pdo->exec('DELETE FROM client_sessions');
                    } catch (\Throwable $_ce) {}
                } catch (\Throwable $_e) {}
            } else {
                $users = Db::readUsers();
                foreach ($users as $i => $u) {
                    $nextVer = ((int)($u['sessionVersion'] ?? 1)) + 1;
                    $users[$i]['sessionVersion'] = $nextVer;
                    $users[$i]['resetSessionFloor'] = $nextVer;
                    $users[$i]['singleDeviceEnforced'] = true;
                    $users[$i]['sessionLoggedOut'] = true;
                    $users[$i]['activeDeviceSessions'] = [];
                    $users[$i]['forcedLogoutAt'] = $now;
                    $users[$i]['forcedLogoutCount'] = ((int)($u['forcedLogoutCount'] ?? 0)) + 1;
                    $users[$i]['updatedAt'] = Db::isoNow();
                    $affectedCount++;
                }
                Db::writeUsers($users, ['immediate' => true]);
            }
        } else {
            // Surgical bulk force logout (Selected, 0-Credit Pullers, Chrome Ext Only, Suspects, or Active 24h)
            $targetIds = [];
            if (in_array($scope, ['selected', 'suspects', 'zero_credit'], true) && !empty($suspectIdsInput)) {
                foreach ($suspectIdsInput as $sid) {
                    $targetIds[$sid] = true;
                }
            } elseif ($scope === 'extension') {
                $rows = Helpers::readLiveActivityRows($now - 24 * 3600);
                foreach ($rows as $r) {
                    $uid = (int)($r['user_id'] ?? 0);
                    $ct = strtolower(trim((string)($r['client_type'] ?? '')));
                    $ev = trim((string)($r['ext_version'] ?? ''));
                    $isDesk = ($ct === 'desktop') || ($ev !== '' && version_compare($ev, '2.0', '>='));
                    if ($uid > 0 && !$isDesk) {
                        $targetIds[$uid] = true;
                    }
                }
            } else {
                $rows = Helpers::readLiveActivityRows($now - 24 * 3600);
                foreach ($rows as $r) {
                    $uid = (int)($r['user_id'] ?? 0);
                    if ($uid > 0) {
                        $targetIds[$uid] = true;
                    }
                }
            }
            $idsList = array_keys($targetIds);
            if ($useMysqlFast) {
                foreach ($idsList as $uid) {
                    $u = Db::findUserByIdMysql($uid);
                    if (!$u) continue;
                    $nextVer = ((int)($u['sessionVersion'] ?? 1)) + 1;
                    $u['sessionVersion'] = $nextVer;
                    $u['resetSessionFloor'] = $nextVer;
                    $u['singleDeviceEnforced'] = true;
                    $u['sessionLoggedOut'] = true;
                    $u['activeDeviceSessions'] = [];
                    $u['forcedLogoutAt'] = $now;
                    $u['forcedLogoutCount'] = ((int)($u['forcedLogoutCount'] ?? 0)) + 1;
                    $u['updatedAt'] = Db::isoNow();
                    Db::upsertSingleUser($u);
                    Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                    Helpers::recordUserActivityEvent($uid, 'FORCE_LOGOUT', 'Bulk Force Logout by Admin (' . $scope . ')', ['ip' => '', 'clientType' => 'admin']);
                    $affectedCount++;
                }
            } else {
                $users = Db::readUsers();
                $changed = false;
                foreach ($users as $i => $u) {
                    $uid = (int)($u['id'] ?? 0);
                    if (isset($targetIds[$uid])) {
                        $nextVer = ((int)($u['sessionVersion'] ?? 1)) + 1;
                        $users[$i]['sessionVersion'] = $nextVer;
                        $users[$i]['resetSessionFloor'] = $nextVer;
                        $users[$i]['singleDeviceEnforced'] = true;
                        $users[$i]['sessionLoggedOut'] = true;
                        $users[$i]['activeDeviceSessions'] = [];
                        $users[$i]['forcedLogoutAt'] = $now;
                        $users[$i]['forcedLogoutCount'] = ((int)($u['forcedLogoutCount'] ?? 0)) + 1;
                        $users[$i]['updatedAt'] = Db::isoNow();
                        Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                        Helpers::recordUserActivityEvent($uid, 'FORCE_LOGOUT', 'Bulk Force Logout by Admin (' . $scope . ')', ['ip' => '', 'clientType' => 'admin']);
                        $affectedCount++;
                        $changed = true;
                    }
                }
                if ($changed) {
                    Db::writeUsers($users, ['immediate' => true]);
                }
            }
        }

        if ($cooldownMinutes > 0) {
            $settings['forceLogoutCooldown'] = [
                'untilTs' => $now + ($cooldownMinutes * 60),
                'startedAt' => $now,
                'minutes' => $cooldownMinutes,
                'scope' => $scope,
                'affectedCount' => $affectedCount,
            ];
        } else {
            $settings['forceLogoutCooldown'] = [
                'untilTs' => 0,
                'startedAt' => $now,
                'minutes' => 0,
                'scope' => $scope,
                'affectedCount' => $affectedCount,
            ];
        }
        Db::writeSettings($settings);

        $scopeLabel = $scope === 'all' ? 'ALL users' : ($scope === 'suspects' ? 'flagged suspects' : 'active 24h users');
        $cdMsg = $cooldownMinutes > 0 ? " Login cooldown active for {$cooldownMinutes} min." : ' Users can re-login immediately (watch Monitor to track returns).';
        Http::json([
            'success' => true,
            'scope' => $scope,
            'affectedCount' => $affectedCount,
            'cooldownMinutes' => $cooldownMinutes,
            'untilTs' => $cooldownMinutes > 0 ? ($now + $cooldownMinutes * 60) : 0,
            'message' => "Force logged out {$affectedCount} {$scopeLabel}!{$cdMsg}",
        ]);
    }

    private static function adminReportsClearLogoutCooldown(): void
    {
        $settings = Db::readSettings();
        $settings['forceLogoutCooldown'] = [
            'untilTs' => 0,
            'startedAt' => 0,
            'minutes' => 0,
            'scope' => 'all',
            'affectedCount' => 0,
        ];
        Db::writeSettings($settings);
        Http::json([
            'success' => true,
            'message' => 'Login cooldown cancelled — users can now sign in immediately.',
        ]);
    }

    private static function adminReportsUserCooldown(): void
    {
        $body = Http::body();
        $ids = [];
        if (is_array($body['userIds'] ?? null)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $body['userIds']))));
        } elseif (!empty($body['userId'])) {
            $singleId = (int)$body['userId'];
            if ($singleId > 0) {
                $ids = [$singleId];
            }
        }
        if (empty($ids)) {
            Http::json(['success' => false, 'error' => 'Select at least 1 user first.'], 400);
        }

        $minutes = isset($body['minutes']) ? (int)$body['minutes'] : 0;
        $actionRaw = strtolower(trim((string)($body['action'] ?? '')));
        if ($actionRaw !== 'set' && $actionRaw !== 'clear') {
            $actionRaw = $minutes > 0 ? 'set' : 'clear';
        }
        $isSet = ($actionRaw === 'set');
        if ($isSet) {
            if ($minutes < 1) {
                Http::json(['success' => false, 'error' => 'Cooldown minutes must be at least 1.'], 400);
            }
            $minutes = min(10080, $minutes); // max 7 days
        }
        $forceLogout = $isSet && (!array_key_exists('forceLogout', $body) || !empty($body['forceLogout']));
        $reason = trim((string)($body['reason'] ?? ''));
        if ($reason === '' && $isSet) {
            $reason = "Manual {$minutes}m cooldown by Admin";
        }
        $now = time();
        $untilTs = $isSet ? ($now + $minutes * 60) : 0;
        $ids = array_slice($ids, 0, 200);
        $useMysqlFast = \App\Database::isEnabled();
        $affected = 0;

        $applyCooldownToUser = static function (array &$u) use ($isSet, $untilTs, $minutes, $now, $reason, $forceLogout): void {
            if ($isSet) {
                $u['cooldownUntilTs'] = $untilTs;
                $u['cooldownMinutes'] = $minutes;
                $u['cooldownSetAt'] = $now;
                $u['cooldownReason'] = $reason;
                if ($forceLogout) {
                    $nextVer = ((int)($u['sessionVersion'] ?? 1)) + 1;
                    $u['sessionVersion'] = $nextVer;
                    $u['resetSessionFloor'] = $nextVer;
                    $u['singleDeviceEnforced'] = true;
                    $u['sessionLoggedOut'] = true;
                    $u['activeDeviceSessions'] = [];
                    $u['forcedLogoutAt'] = $now;
                    $u['forcedLogoutCount'] = ((int)($u['forcedLogoutCount'] ?? 0)) + 1;
                }
            } else {
                $u['cooldownUntilTs'] = 0;
                $u['cooldownMinutes'] = 0;
                $u['cooldownSetAt'] = 0;
                $u['cooldownReason'] = '';
            }
            $u['updatedAt'] = Db::isoNow();
        };

        if ($useMysqlFast) {
            foreach ($ids as $uid) {
                $u = Db::findUserByIdMysql($uid);
                if (!$u) {
                    continue;
                }
                $applyCooldownToUser($u);
                Db::upsertSingleUser($u);
                if ($isSet && $forceLogout) {
                    Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                }
                Helpers::recordUserActivityEvent(
                    $uid,
                    $isSet ? 'COOLDOWN_SET' : 'COOLDOWN_CLEARED',
                    $isSet
                        ? ("Personal cooldown set for {$minutes}m by Admin" . ($forceLogout ? ' (Force Logged Out)' : ''))
                        : 'Personal cooldown ended early by Admin',
                    ['ip' => '', 'clientType' => 'admin']
                );
                $affected++;
            }
        } else {
            $users = Db::readUsers();
            $idMap = array_fill_keys($ids, true);
            foreach ($users as $i => $u) {
                $uid = (int)($u['id'] ?? 0);
                if (!isset($idMap[$uid])) {
                    continue;
                }
                $applyCooldownToUser($users[$i]);
                if ($isSet && $forceLogout) {
                    Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                }
                Helpers::recordUserActivityEvent(
                    $uid,
                    $isSet ? 'COOLDOWN_SET' : 'COOLDOWN_CLEARED',
                    $isSet
                        ? ("Personal cooldown set for {$minutes}m by Admin" . ($forceLogout ? ' (Force Logged Out)' : ''))
                        : 'Personal cooldown ended early by Admin',
                    ['ip' => '', 'clientType' => 'admin']
                );
                $affected++;
            }
            if ($affected > 0) {
                Db::writeUsers($users, ['immediate' => true]);
            }
        }

        $msg = $isSet
            ? "Cooldown ({$minutes} min) applied to {$affected} user(s)" . ($forceLogout ? ' & signed out immediately.' : '.')
            : "Cooldown ended for {$affected} user(s) — they can access immediately.";
        Http::json([
            'success' => true,
            'action' => $actionRaw,
            'affectedCount' => $affected,
            'minutes' => $isSet ? $minutes : 0,
            'untilTs' => $untilTs,
            'message' => $msg,
        ]);
    }

    private static function adminReportsBulkSuspend(): void
    {
        $body = Http::body();
        $ids = is_array($body['userIds'] ?? null)
            ? array_values(array_unique(array_filter(array_map('intval', $body['userIds']))))
            : [];
        if (empty($ids)) {
            Http::json(['success' => false, 'error' => 'Select at least 1 user first.'], 400);
        }
        $reason = trim((string)($body['reason'] ?? 'Bulk suspended by Admin (Monitor)'));
        $useMysqlFast = \App\Database::isEnabled();
        $count = 0;

        if ($useMysqlFast) {
            foreach (array_slice($ids, 0, 100) as $uid) {
                $u = Db::findUserByIdMysql($uid);
                if (!$u) continue;
                $snap = self::captureUserSuspensionSnapshot($uid, $reason);
                $u['status'] = 'suspended';
                $u['isLocked'] = true;
                $u['suspendedBy'] = 'admin';
                $u['lockReason'] = $snap['reason'] ?? $reason;
                $u['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                $u['resetSessionFloor'] = $u['sessionVersion'];
                $u['singleDeviceEnforced'] = true;
                $u['activeDeviceSessions'] = [];
                $u['suspensionSnapshot'] = $snap;
                $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                array_unshift($hist, $snap);
                $u['suspensionHistory'] = array_slice($hist, 0, 5);
                $u['updatedAt'] = Db::isoNow();
                Db::upsertSingleUser($u);
                Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                Helpers::recordUserActivityEvent($uid, 'SUSPENDED', $snap['reason'] ?? $reason, ['ip' => (string)($snap['lastIp'] ?? ''), 'clientType' => 'admin']);
                $count++;
            }
        } else {
            $users = Db::readUsers();
            $idMap = array_fill_keys(array_slice($ids, 0, 100), true);
            foreach ($users as $i => $u) {
                $uid = (int)($u['id'] ?? 0);
                if (!isset($idMap[$uid])) continue;
                $snap = self::captureUserSuspensionSnapshot($uid, $reason);
                $users[$i]['status'] = 'suspended';
                $users[$i]['isLocked'] = true;
                $users[$i]['suspendedBy'] = 'admin';
                $users[$i]['lockReason'] = $snap['reason'] ?? $reason;
                $users[$i]['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                $users[$i]['resetSessionFloor'] = $users[$i]['sessionVersion'];
                $users[$i]['singleDeviceEnforced'] = true;
                $users[$i]['activeDeviceSessions'] = [];
                $users[$i]['suspensionSnapshot'] = $snap;
                $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                array_unshift($hist, $snap);
                $users[$i]['suspensionHistory'] = array_slice($hist, 0, 5);
                $users[$i]['updatedAt'] = Db::isoNow();
                Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                Helpers::recordUserActivityEvent($uid, 'SUSPENDED', $snap['reason'] ?? $reason, ['ip' => (string)($snap['lastIp'] ?? ''), 'clientType' => 'admin']);
                $count++;
            }
            if ($count > 0) {
                Db::writeUsers($users, ['immediate' => true]);
            }
        }
        Http::json([
            'success' => true,
            'suspendedCount' => $count,
            'message' => "Suspended {$count} selected user(s) & revoked all sessions.",
        ]);
    }

    /**
     * Ghost Admin User Panel Inspector:
     * 100% read-only under Admin JWT. NEVER logs the user out, NEVER updates sessionVersion/devices,
     * and NEVER records Admin's IP into live_activity or Same-IP/Dual-IP radar!
     */
    private static function adminReportsUserInspector(int $userId): void
    {
        if ($userId <= 0) {
            Http::json(['success' => false, 'error' => 'Valid userId is required.'], 400);
        }
        $useMysqlFast = \App\Database::isEnabled();
        $user = null;
        if ($useMysqlFast) {
            $user = Db::findUserByIdMysql($userId);
        } else {
            foreach (Db::readUsers() as $u) {
                if ((int)($u['id'] ?? 0) === $userId) {
                    $user = $u;
                    break;
                }
            }
        }
        if (!$user) {
            Http::json(['success' => false, 'error' => 'User not found.'], 404);
        }

        $now = time();
        $todayPkt = gmdate('Y-m-d', $now + 5 * 3600);
        $rows = Helpers::readLiveActivityRows($now - 48 * 3600);
        $userRows = [];
        $ipsToGeo = [];
        foreach ($rows as $r) {
            if ((int)($r['user_id'] ?? 0) !== $userId) {
                continue;
            }
            $userRows[] = $r;
            $rIp = trim((string)($r['ip'] ?? ''));
            if ($rIp !== '') {
                $ipsToGeo[] = $rIp;
            }
        }
        if (!empty($user['lastLoginIp'])) {
            $ipsToGeo[] = (string)$user['lastLoginIp'];
        }
        $events = Helpers::readUserActivityEvents($userId, 60);
        foreach ($events as $ev) {
            $eIp = trim((string)($ev['ip'] ?? ''));
            if ($eIp !== '') {
                $ipsToGeo[] = $eIp;
            }
        }
        $geoMap = Helpers::resolveIpCountries($ipsToGeo);
        $defGeo = Helpers::formatCountryMeta('');

        $ipSummary = [];
        $slots24 = [];
        $slots1h = [];
        $shadowSlots = [];
        $cookieDays = [];
        $c5m = 0;
        $c1h = 0;
        $c24h = 0;
        $crToday = 0;
        $etag304 = 0;
        $projHits = 0;
        $rapidBurst = 0;
        $minToday = 0;
        foreach ($userRows as $r) {
            $ip = trim((string)($r['ip'] ?? ''));
            $isToday = ((string)($r['active_day'] ?? '') === $todayPkt);
            $cWin = (int)($r['cookie_window_start'] ?? 0);
            $in1h = ($cWin > 0 && ($now - $cWin) < 3600);
            $c5Win = (int)($r['cookie_5m_window_start'] ?? 0);
            $in5m = ($c5Win > 0 && ($now - $c5Win) < 300);

            $rowC1h = $in1h ? (int)($r['cookie_fetches_1h'] ?? 0) : 0;
            $rowC24h = $isToday ? (int)($r['cookie_fetches_24h'] ?? 0) : 0;
            $rowC5m = $in5m ? (int)($r['cookie_fetches_5m'] ?? 0) : 0;
            $c5m += $rowC5m;
            $c1h += $rowC1h;
            $c24h += $rowC24h;
            if ($in1h) {
                $rapidBurst += (int)($r['rapid_burst_hits'] ?? 0);
            }
            if ($isToday) {
                $crToday += (int)($r['credits_used_today'] ?? 0);
                $etag304 += (int)($r['etag_304_hits'] ?? 0);
                $projHits += (int)($r['projects_hits'] ?? 0);
                $minToday += (int)($r['active_minutes_today'] ?? 0);
            }
            $s24 = !empty($r['slots_hit_json']) ? (json_decode((string)$r['slots_hit_json'], true) ?: []) : [];
            foreach ($s24 as $sn) {
                if ((int)$sn > 0) $slots24[(int)$sn] = true;
            }
            if ($in1h) {
                $s1h = !empty($r['slots_hit_1h_json']) ? (json_decode((string)$r['slots_hit_1h_json'], true) ?: []) : [];
                foreach ($s1h as $sn1) {
                    if ((int)$sn1 > 0) $slots1h[(int)$sn1] = true;
                }
            }
            if ($isToday && !empty($r['shadow_regrab_json'])) {
                $sh = json_decode((string)$r['shadow_regrab_json'], true) ?: [];
                foreach ($sh as $shn) {
                    if ((int)$shn > 0) $shadowSlots[(int)$shn] = true;
                }
            }
            if (!empty($r['cookie_days_json'])) {
                $cd = json_decode((string)$r['cookie_days_json'], true) ?: [];
                foreach ($cd as $dStr) {
                    if ($dStr !== '') $cookieDays[(string)$dStr] = true;
                }
            }
            $ipSummary[] = [
                'ip' => $ip,
                'country' => $geoMap[$ip] ?? $defGeo,
                'clientType' => (string)($r['client_type'] ?? ''),
                'desktopVersion' => (string)($r['desktop_version'] ?? ''),
                'extVersion' => (string)($r['ext_version'] ?? ''),
                'cookieFetches5m' => $rowC5m,
                'cookieFetches1h' => $rowC1h,
                'cookieFetches24h' => $rowC24h,
                'lastSeenAt' => (int)($r['last_seen_at'] ?? 0),
                'lastSeenAgoSec' => max(0, $now - (int)($r['last_seen_at'] ?? 0)),
                'endpointLast' => (string)($r['endpoint_last'] ?? ''),
            ];
        }
        usort($ipSummary, static fn(array $a, array $b): int => ((int)$b['lastSeenAt']) <=> ((int)$a['lastSeenAt']));

        $formattedEvents = [];
        foreach ($events as $ev) {
            $eIp = trim((string)($ev['ip'] ?? ''));
            $ts = (int)($ev['created_at'] ?? 0);
            $formattedEvents[] = [
                'type' => (string)($ev['event_type'] ?? ''),
                'detail' => (string)($ev['detail'] ?? ''),
                'ip' => $eIp,
                'country' => ($eIp !== '' && isset($geoMap[$eIp])) ? $geoMap[$eIp] : $defGeo,
                'extVersion' => (string)($ev['ext_version'] ?? ''),
                'clientType' => (string)($ev['client_type'] ?? ''),
                'slotNumber' => (int)($ev['slot_number'] ?? 0),
                'createdAt' => $ts,
                'agoSec' => $ts > 0 ? max(0, $now - $ts) : 0,
            ];
        }

        $projects = Db::readUserProjectVault($userId, $user);
        $projectPreviews = [];
        foreach (array_slice($projects, 0, 12) as $p) {
            if (!is_array($p)) continue;
            $projectPreviews[] = [
                'id' => (string)($p['id'] ?? ''),
                'title' => (string)($p['title'] ?? ($p['name'] ?? 'Untitled Project')),
                'url' => (string)($p['url'] ?? ''),
                'updatedAt' => (string)($p['updatedAt'] ?? ($p['createdAt'] ?? '')),
            ];
        }

        $activeSessions = Helpers::normalizeActiveDeviceSessions($user);
        $credRem = max(0, (int)($user['credits'] ?? 0));
        $credTot = max($credRem, (int)($user['creditsTotal'] ?? 0));
        $slots24List = array_map('intval', array_keys($slots24));
        sort($slots24List);
        $slots1hList = array_map('intval', array_keys($slots1h));
        sort($slots1hList);
        $shadowList = array_map('intval', array_keys($shadowSlots));
        sort($shadowList);

        Http::json([
            'success' => true,
            'ghostMode' => true,
            'ghostNotice' => 'Read-Only Ghost View: User stays logged in, and Admin IP is NEVER mixed or recorded.',
            'user' => [
                'id' => (int)$user['id'],
                'name' => (string)($user['name'] ?? ''),
                'email' => (string)($user['email'] ?? ''),
                'plan' => (string)($user['plan'] ?? 'pro'),
                'status' => (string)($user['status'] ?? 'active'),
                'isSuspended' => strtolower((string)($user['status'] ?? 'active')) === 'suspended' || !empty($user['isLocked']),
                'suspendedBy' => $user['suspendedBy'] ?? null,
                'resellerName' => !empty($user['resellerName']) ? (string)$user['resellerName'] : 'Direct / Admin',
                'addedBy' => (string)($user['addedBy'] ?? 'Admin'),
                'daysRemaining' => Db::calculateDaysRemaining($user['planExpiresAt'] ?? null),
                'planExpiresAt' => $user['planExpiresAt'] ?? null,
                'createdAt' => $user['createdAt'] ?? null,
                'lastLoginAt' => $user['lastLoginAt'] ?? null,
                'lastLoginIp' => (string)($user['lastLoginIp'] ?? ''),
                'lastLoginCountry' => !empty($user['lastLoginIp']) ? ($geoMap[(string)$user['lastLoginIp']] ?? $defGeo) : $defGeo,
                'maxDevices' => Helpers::getUserMaxDevices($user),
                'deviceSwitchCount' => (int)($user['deviceSwitchCount'] ?? 0),
                'activeDevices' => $activeSessions,
                'credits' => $credRem,
                'creditsTotal' => $credTot,
                'creditsSpentEver' => max(0, $credTot - $credRem),
                'plainPasswordHint' => $user['plainPasswordHint'] ?? null,
                'forcedLogoutAt' => (int)($user['forcedLogoutAt'] ?? 0),
                'forcedLogoutCount' => (int)($user['forcedLogoutCount'] ?? 0),
                'cooldownUntilTs' => ((int)($user['cooldownUntilTs'] ?? 0) > $now) ? (int)$user['cooldownUntilTs'] : 0,
                'cooldownRemainingSec' => max(0, ((int)($user['cooldownUntilTs'] ?? 0)) - $now),
                'cooldownActive' => ((int)($user['cooldownUntilTs'] ?? 0)) > $now,
                'cooldownMinutes' => ((int)($user['cooldownUntilTs'] ?? 0) > $now) ? (int)($user['cooldownMinutes'] ?? 0) : 0,
                'cooldownReason' => ((int)($user['cooldownUntilTs'] ?? 0) > $now) ? (string)($user['cooldownReason'] ?? '') : '',
                'suspensionSnapshot' => $user['suspensionSnapshot'] ?? null,
                'suspensionHistory' => is_array($user['suspensionHistory'] ?? null) ? $user['suspensionHistory'] : [],
            ],
            'telemetry' => [
                'cookieFetches5m' => $c5m,
                'cookieFetches1h' => $c1h,
                'cookieFetches24h' => $c24h,
                'rapidBurstHits' => $rapidBurst,
                'creditsUsedToday' => $crToday,
                'etag304Hits' => $etag304,
                'projectsHits' => $projHits,
                'activeMinutesToday' => $minToday,
                'slotsHit1h' => $slots1hList,
                'slotsHit24h' => $slots24List,
                'shadowRegrabSlots' => $shadowList,
                'cookieDaysCount' => count($cookieDays),
                'cookieDays' => array_keys($cookieDays),
            ],
            'ips' => $ipSummary,
            'projectsCount' => count($projects),
            'projects' => $projectPreviews,
            'events' => $formattedEvents,
        ]);
    }

    private static function adminReportsSuspendIp(): void
    {
        $body = Http::body();
        $ip = trim((string)($body['ip'] ?? ''));
        $windowMin = max(5, min(1440, (int)($body['windowMinutes'] ?? 60)));
        if ($ip === '') {
            Http::json(['success' => false, 'error' => 'Valid IP address is required.'], 400);
        }
        $cutoff = time() - ($windowMin * 60);
        $rows = Helpers::readLiveActivityRows($cutoff);
        $targetUserIds = [];
        foreach ($rows as $row) {
            if (trim((string)($row['ip'] ?? '')) === $ip && !empty($row['user_id'])) {
                $targetUserIds[(int)$row['user_id']] = true;
            }
        }
        $ids = array_keys($targetUserIds);
        if (empty($ids)) {
            Http::json(['success' => false, 'error' => "No active accounts found on IP {$ip} within the selected window."], 404);
        }

        $suspendedEmails = [];
        if (\App\Database::isEnabled()) {
            foreach ($ids as $uid) {
                $u = Db::findUserByIdMysql($uid);
                if (!$u) {
                    continue;
                }
                $snap = self::captureUserSuspensionSnapshot($uid, "Same-IP cluster suspend (IP {$ip})");
                $u['status'] = 'suspended';
                $u['isLocked'] = true;
                $u['suspendedBy'] = 'admin';
                $u['lockReason'] = $snap['reason'] ?? "Suspended by Admin (IP {$ip})";
                $u['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                $u['activeDeviceSessions'] = [];
                $u['suspensionSnapshot'] = $snap;
                $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                array_unshift($hist, $snap);
                $u['suspensionHistory'] = array_slice($hist, 0, 5);
                $u['updatedAt'] = Db::isoNow();
                Db::upsertSingleUser($u);
                Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                $suspendedEmails[] = (string)($u['email'] ?? "#$uid");
            }
        } else {
            $users = Db::readUsers();
            $changed = false;
            foreach ($users as $i => $u) {
                if (isset($targetUserIds[(int)($u['id'] ?? 0)])) {
                    $snap = self::captureUserSuspensionSnapshot((int)$u['id'], "Same-IP cluster suspend (IP {$ip})");
                    $users[$i]['status'] = 'suspended';
                    $users[$i]['isLocked'] = true;
                    $users[$i]['suspendedBy'] = 'admin';
                    $users[$i]['lockReason'] = $snap['reason'] ?? "Suspended by Admin (IP {$ip})";
                    $users[$i]['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                    $users[$i]['activeDeviceSessions'] = [];
                    $users[$i]['suspensionSnapshot'] = $snap;
                    $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                    array_unshift($hist, $snap);
                    $users[$i]['suspensionHistory'] = array_slice($hist, 0, 5);
                    $users[$i]['updatedAt'] = Db::isoNow();
                    Helpers::purgeActiveClientSessionsForUser($u['id'], (string)($u['email'] ?? ''));
                    $suspendedEmails[] = (string)($u['email'] ?? '');
                    $changed = true;
                }
            }
            if ($changed) {
                Db::writeUsers($users, ['immediate' => true]);
            }
        }

        Http::json([
            'success' => true,
            'ip' => $ip,
            'suspendedCount' => count($suspendedEmails),
            'suspendedEmails' => $suspendedEmails,
            'message' => 'Suspended ' . count($suspendedEmails) . " account(s) active on IP {$ip} & revoked all sessions.",
        ]);
    }
}
