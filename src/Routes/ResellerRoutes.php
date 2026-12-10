<?php
declare(strict_types=1);

namespace App\Routes;

use App\Db;
use App\Helpers;
use App\Http;

final class ResellerRoutes
{
    public static function dispatch(string $method, string $path): bool
    {
        if ($method === 'POST' && $path === '/reseller/login') {
            self::resellerLogin();
            return true;
        }
        if ($method === 'GET' && $path === '/reseller/me') {
            $r = Helpers::requireReseller();
            self::resellerMe($r);
            return true;
        }
        if ($method === 'POST' && $path === '/reseller/change-password') {
            $r = Helpers::requireReseller();
            self::changePassword($r);
            return true;
        }
        if ($method === 'GET' && $path === '/reseller/message-template') {
            $r = Helpers::requireReseller();
            $settings = Db::readSettings();
            $defaultTpl = (string)($settings['welcomeMessageTemplate'] ?? Db::defaultSettings()['welcomeMessageTemplate']);
            $customTpl = trim((string)($r['welcomeMessageTemplate'] ?? ''));
            Http::json([
                'success' => true,
                'template' => $customTpl !== '' ? $customTpl : $defaultTpl,
                'isCustom' => $customTpl !== '',
                'whatsapp' => (string)($r['whatsapp'] ?? ''),
            ]);
        }
        if ($method === 'PUT' && $path === '/reseller/message-template') {
            $r = Helpers::requireReseller();
            $body = Http::body();
            $tpl = trim((string)($body['template'] ?? ''));
            $resellers = Db::readResellers();
            foreach ($resellers as $i => $item) {
                if ((int)($item['id'] ?? 0) === (int)$r['id']) {
                    if ($tpl === '') {
                        unset($resellers[$i]['welcomeMessageTemplate']);
                    } else {
                        $resellers[$i]['welcomeMessageTemplate'] = $tpl;
                    }
                    Db::writeResellers($resellers);
                    break;
                }
            }
            $settings = Db::readSettings();
            $effective = $tpl !== '' ? $tpl : (string)($settings['welcomeMessageTemplate'] ?? Db::defaultSettings()['welcomeMessageTemplate']);
            Http::json(['success' => true, 'message' => 'Message template saved!', 'template' => $effective]);
        }
        if ($method === 'POST' && $path === '/reseller/payments') {
            $r = Helpers::requireReseller();
            self::submitPayment($r);
            return true;
        }
        if ($method === 'GET' && $path === '/reseller/payments') {
            $r = Helpers::requireReseller();
            $payments = Db::readResellerPayments();
            $mine = array_values(array_filter($payments, fn($p) => ($p['resellerId'] ?? null) === $r['id']));
            Http::json(['success' => true, 'payments' => $mine]);
        }
        if ($method === 'GET' && $path === '/reseller/users') {
            $r = Helpers::requireReseller();
            self::resellerUsersList($r);
            return true;
        }
        if ($method === 'POST' && $path === '/reseller/users') {
            $r = Helpers::requireReseller();
            self::resellerCreateUser($r);
            return true;
        }
        if ($method === 'POST' && $path === '/reseller/users/bulk') {
            $r = Helpers::requireReseller();
            self::resellerBulkCreateUsers($r);
            return true;
        }
        if ($method === 'PUT' && preg_match('#^/reseller/users/(\d+)$#', $path, $m)) {
            $r = Helpers::requireReseller();
            self::resellerUpdateUser($r, (int)$m[1]);
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/reseller/users/(\d+)$#', $path, $m)) {
            $r = Helpers::requireReseller();
            self::resellerDeleteUser($r, (int)$m[1]);
            return true;
        }

        // Admin Reseller Management
        if ($method === 'POST' && $path === '/admin/resellers/enforce-single-device') {
            Helpers::requireAdmin();
            self::adminEnforceSingleDevice();
            return true;
        }
        if ($method === 'GET' && $path === '/admin/resellers/analytics') {
            Helpers::requireAdmin();
            self::adminResellerAnalytics();
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/resellers/(\d+)/users/bulk-action$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminResellerUsersBulkAction((int)$m[1]);
            return true;
        }
        if ($method === 'GET' && preg_match('#^/admin/resellers/(\d+)/users$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminResellerUsers((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/resellers/(\d+)/clear-dues$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminClearDues((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/resellers/(\d+)/record-payment$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminRecordPayment((int)$m[1]);
            return true;
        }
        if ($method === 'GET' && $path === '/admin/resellers') {
            Helpers::requireAdmin();
            self::adminResellersList();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/resellers') {
            Helpers::requireAdmin();
            self::adminCreateReseller();
            return true;
        }
        if ($method === 'PUT' && preg_match('#^/admin/resellers/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminUpdateReseller((int)$m[1]);
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/admin/resellers/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminDeleteReseller((int)$m[1]);
            return true;
        }
        if ($method === 'GET' && $path === '/admin/reseller-payments') {
            Helpers::requireAdmin();
            Http::json(['success' => true, 'payments' => Db::readResellerPayments()]);
        }
        if ($method === 'PUT' && preg_match('#^/admin/reseller-payments/(\d+)/approve$#', $path, $m)) {
            $admin = Helpers::requireAdmin();
            self::adminApprovePayment((int)$m[1], $admin);
            return true;
        }
        if ($method === 'PUT' && preg_match('#^/admin/reseller-payments/(\d+)/reject$#', $path, $m)) {
            $admin = Helpers::requireAdmin();
            self::adminRejectPayment((int)$m[1], $admin);
            return true;
        }
        if ($method === 'GET' && $path === '/admin/settings/reseller-config') {
            Helpers::requireAdmin();
            $settings = Db::readSettings();
            $defaults = Db::defaultSettings();
            Http::json([
                'success' => true,
                'bankDetails' => $settings['resellerBankDetails'] ?? $defaults['resellerBankDetails'],
                'broadcast' => $settings['resellerBroadcast'] ?? $defaults['resellerBroadcast'],
                'rates' => $settings['resellerRates'] ?? $defaults['resellerRates'],
                'usdRate' => (float)($settings['resellerUsdRate'] ?? 300),
                'showOnlineStatus' => !array_key_exists('resellerShowOnlineStatus', $settings) || !empty($settings['resellerShowOnlineStatus']),
                'planCredits' => Helpers::getResellerPlanCredits(null, $settings),
                'planDurations' => Helpers::getPlanDurations($settings),
            ]);
        }
        if ($method === 'PUT' && $path === '/admin/settings/reseller-bank') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $cur = $settings['resellerBankDetails'] ?? [];
            $settings['resellerBankDetails'] = [
                'bankName' => array_key_exists('bankName', $body) ? trim((string)$body['bankName']) : ($cur['bankName'] ?? 'Raqami Islamic Digital Bank'),
                'accountTitle' => array_key_exists('accountTitle', $body) ? trim((string)$body['accountTitle']) : ($cur['accountTitle'] ?? 'Muhammad Usman'),
                'accountNumber' => array_key_exists('accountNumber', $body) ? trim((string)$body['accountNumber']) : ($cur['accountNumber'] ?? '024798897813'),
                'iban' => array_key_exists('iban', $body) ? trim((string)$body['iban']) : ($cur['iban'] ?? 'PK04ROMI0000024798897813'),
                'instructions' => array_key_exists('instructions', $body) ? trim((string)$body['instructions']) : ($cur['instructions'] ?? ''),
                'updatedAt' => Db::isoNow(),
            ];
            Db::writeSettings($settings);
            Http::json(['success' => true, 'message' => 'Reseller bank payment details updated successfully', 'bankDetails' => $settings['resellerBankDetails']]);
        }
        if ($method === 'PUT' && $path === '/admin/settings/reseller-broadcast') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $settings['resellerBroadcast'] = [
                'enabled' => array_key_exists('enabled', $body) ? (bool)$body['enabled'] : true,
                'title' => array_key_exists('title', $body) ? trim((string)$body['title']) : 'Hello dear resellers,',
                'message' => array_key_exists('message', $body) ? trim((string)$body['message']) : '',
                'phone1' => array_key_exists('phone1', $body) ? trim((string)$body['phone1']) : '+92 331 0356428',
                'phone2' => array_key_exists('phone2', $body) ? trim((string)$body['phone2']) : '+92 319 8273690',
                'updatedAt' => Db::isoNow(),
            ];
            Db::writeSettings($settings);
            Http::json(['success' => true, 'message' => 'Reseller broadcast announcement updated successfully', 'broadcast' => $settings['resellerBroadcast']]);
        }
        if ($method === 'PUT' && $path === '/admin/settings/reseller-rates') {
            Helpers::requireAdmin();
            $body = Http::body();
            $settings = Db::readSettings();
            $curRates = is_array($settings['resellerRates'] ?? null) ? $settings['resellerRates'] : [];
            $settings['resellerRates'] = [
                'basic' => array_key_exists('basic', $body) ? (float)$body['basic'] : (float)($curRates['basic'] ?? 0),
                'pro' => array_key_exists('pro', $body) ? (float)$body['pro'] : (float)($curRates['pro'] ?? 500),
                'ultra' => array_key_exists('ultra', $body) ? (float)$body['ultra'] : (float)($curRates['ultra'] ?? 800),
                'plus' => array_key_exists('plus', $body) ? (float)$body['plus'] : (float)($curRates['plus'] ?? 500),
                'max' => array_key_exists('max', $body) ? (float)$body['max'] : (float)($curRates['max'] ?? 800),
                'vibe' => 0,
            ];
            $curCredits = Helpers::getResellerPlanCredits(null, $settings);
            $inPlanCr = is_array($body['planCredits'] ?? null) ? $body['planCredits'] : [];
            $nextProCr = isset($body['proCredits']) && is_numeric($body['proCredits'])
                ? max(100, (int)$body['proCredits'])
                : (isset($inPlanCr['pro']) && is_numeric($inPlanCr['pro']) ? max(100, (int)$inPlanCr['pro']) : $curCredits['pro']);
            $nextMaxCr = isset($body['maxCredits']) && is_numeric($body['maxCredits'])
                ? max(100, (int)$body['maxCredits'])
                : (isset($inPlanCr['max']) && is_numeric($inPlanCr['max']) ? max(100, (int)$inPlanCr['max']) : $curCredits['max']);
            $nextDemoCr = isset($body['demoCredits']) && is_numeric($body['demoCredits'])
                ? max(50, (int)$body['demoCredits'])
                : (isset($inPlanCr['demo']) && is_numeric($inPlanCr['demo']) ? max(50, (int)$inPlanCr['demo']) : $curCredits['demo']);
            $settings['resellerPlanCredits'] = [
                'pro' => $nextProCr,
                'max' => $nextMaxCr,
                'plus' => $nextProCr,
                'ultra' => $nextMaxCr,
                'demo' => $nextDemoCr,
            ];
            if (is_array($settings['plans']['pro'] ?? null)) {
                $settings['plans']['pro']['credits'] = $nextProCr;
            }
            if (is_array($settings['plans']['max'] ?? null)) {
                $settings['plans']['max']['credits'] = $nextMaxCr;
            }
            $curDurations = Helpers::getPlanDurations($settings);
            $inDurations = is_array($body['planDurations'] ?? null) ? $body['planDurations'] : [];
            $nextProDays = isset($body['proDays']) && is_numeric($body['proDays'])
                ? max(1, min(3650, (int)$body['proDays']))
                : (isset($inDurations['pro']) && is_numeric($inDurations['pro']) ? max(1, min(3650, (int)$inDurations['pro'])) : (int)$curDurations['pro']);
            $nextMaxDays = isset($body['maxDays']) && is_numeric($body['maxDays'])
                ? max(1, min(3650, (int)$body['maxDays']))
                : (isset($inDurations['max']) && is_numeric($inDurations['max']) ? max(1, min(3650, (int)$inDurations['max'])) : (int)$curDurations['max']);
            $settings['planDurations'] = [
                'basic' => (int)($curDurations['basic'] ?? 0),
                'pro' => $nextProDays,
                'max' => $nextMaxDays,
                'demo' => 0,
            ];
            if (is_array($settings['plans']['pro'] ?? null)) {
                $settings['plans']['pro']['days'] = $nextProDays;
            }
            if (is_array($settings['plans']['max'] ?? null)) {
                $settings['plans']['max']['days'] = $nextMaxDays;
            }
            if (isset($body['usdRate']) && is_numeric($body['usdRate'])) {
                $settings['resellerUsdRate'] = max(50, min(5000, round((float)$body['usdRate'], 2)));
            } elseif (!isset($settings['resellerUsdRate']) || !is_numeric($settings['resellerUsdRate'])) {
                $settings['resellerUsdRate'] = 300;
            }
            if (array_key_exists('showOnlineStatus', $body)) {
                $settings['resellerShowOnlineStatus'] = (bool)$body['showOnlineStatus'];
            } elseif (!array_key_exists('resellerShowOnlineStatus', $settings)) {
                $settings['resellerShowOnlineStatus'] = true;
            }
            Db::writeSettings($settings);
            Http::json([
                'success' => true,
                'message' => 'Reseller plan rates, credits, durations & settings updated successfully',
                'rates' => $settings['resellerRates'],
                'usdRate' => (float)$settings['resellerUsdRate'],
                'showOnlineStatus' => (bool)$settings['resellerShowOnlineStatus'],
                'planCredits' => $settings['resellerPlanCredits'],
                'planDurations' => $settings['planDurations'],
            ]);
        }

        return false;
    }

    private static function resellerLogin(): void
    {
        $body = Http::body();
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }
        $cleanEmail = Db::sanitizeEmail($email);
        $resellers = Db::readResellers();
        $reseller = null;
        foreach ($resellers as $r) {
            if (Db::sanitizeEmail($r['email'] ?? '') === $cleanEmail) {
                $reseller = $r;
                break;
            }
        }
        if (!$reseller || !Db::verifyPassword($password, $reseller['passwordHash'] ?? '', (string)($reseller['plainPasswordHint'] ?? ''), (string)($reseller['email'] ?? ''))) {
            Http::json(['error' => 'InvalidCredentials', 'message' => 'Invalid reseller email or password'], 401);
        }
        if (($reseller['status'] ?? '') === 'suspended') {
            Http::json(['error' => 'Suspended', 'message' => 'Your reseller account has been suspended'], 403);
        }
        $token = Db::generateToken([
            'resellerId' => $reseller['id'],
            'email' => $reseller['email'],
            'role' => 'reseller',
            'name' => $reseller['name'],
        ]);
        $liveUsersCount = \App\Database::isEnabled()
            ? Db::countUsersByResellerMysql((int)$reseller['id'])
            : count(Db::getUserIndexes(Db::readUsers())['byResellerId'][(string)$reseller['id']] ?? []);
        Http::json([
            'success' => true,
            'token' => $token,
            'reseller' => [
                'id' => $reseller['id'],
                'name' => $reseller['name'],
                'email' => $reseller['email'],
                'allowedUsers' => $reseller['allowedUsers'] ?? 50,
                'usersCreated' => $liveUsersCount,
                'creditsQuota' => $reseller['creditsQuota'] ?? 1000000,
                'whatsapp' => $reseller['whatsapp'] ?? '',
                'status' => $reseller['status'],
            ],
        ]);
    }

    private static function buildOnlineUsersMap(int $windowSec = 600): array
    {
        $rows = Helpers::readLiveActivityRows(time() - max(60, $windowSec));
        $map = [];
        foreach ($rows as $row) {
            $uid = (int)($row['user_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $ts = (int)($row['last_seen_at'] ?? 0);
            if (!isset($map[$uid]) || $ts > $map[$uid]['lastSeenAt']) {
                $map[$uid] = [
                    'lastSeenAt' => $ts,
                    'clientType' => (string)($row['client_type'] ?? ''),
                ];
            }
        }
        return $map;
    }

    private static function resellerMe(array $r): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $users = $useMysqlFast ? Db::readUsersByResellerMysql((int)$r['id']) : Db::readUsers();
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings();
        $myUsers = $useMysqlFast ? $users : (Db::getUserIndexes($users)['byResellerId'][(string)$r['id']] ?? []);
        $now = time();

        $planCounts = ['basic' => 0, 'plus' => 0, 'max' => 0, 'pro' => 0, 'ultra' => 0, 'vibe' => 0];
        foreach ($myUsers as $u) {
            $p = strtolower((string)($u['plan'] ?? 'pro'));
            $planCounts[$p] = ($planCounts[$p] ?? 0) + 1;
        }

        if (count($myUsers) === 0 && (((float)($r['deletedCharges'] ?? 0)) > 0 || ((int)($r['usersCreated'] ?? 0)) !== 0)) {
            $r['deletedCharges'] = 0;
            $r['usersCreated'] = 0;
            $allResellers = Db::readResellers();
            foreach ($allResellers as $ri => $curr) {
                if (($curr['id'] ?? null) === $r['id']) {
                    $allResellers[$ri]['deletedCharges'] = 0;
                    $allResellers[$ri]['usersCreated'] = 0;
                    Db::writeResellers($allResellers);
                    break;
                }
            }
        }

        $billingInfo = Helpers::getResellerBillingInfo($r, $users, $settings);
        $billedMap = [];
        foreach ($billingInfo['myUsers'] as $bu) {
            $billedMap[$bu['id']] = $bu;
        }

        $onlineMap = self::buildOnlineUsersMap(600);
        $activeUsers = 0;
        $activeDemoUsers = 0;
        $expiredUsers = 0;
        $subscribedCount = 0;
        $demoCount = 0;
        $onlineUsersNow = 0;
        $onlineDemoUsersNow = 0;
        $multiDeviceUsers = 0;
        $totalDevicesAllocated = 0;
        foreach ($myUsers as $u) {
            $uidInt = (int)($u['id'] ?? 0);
            $isOnlineU = ($uidInt > 0 && isset($onlineMap[$uidInt]));
            $exp = !empty($u['planExpiresAt']) ? (strtotime((string)$u['planExpiresAt']) ?: 0) : 0;
            $bu = $billedMap[$u['id']] ?? null;
            $isDm = Helpers::isDemoUser($u);
            if ($isDm) {
                $demoCount++;
                if ($exp > $now) {
                    $activeDemoUsers++;
                }
                if ($isOnlineU) {
                    $onlineDemoUsersNow++;
                }
                continue;
            }
            $subscribedCount++;
            if ($isOnlineU) {
                $onlineUsersNow++;
            }
            $uMaxDev = max(1, (int)($u['maxDevices'] ?? 1));
            $totalDevicesAllocated += $uMaxDev;
            if ($uMaxDev > 1) {
                $multiDeviceUsers++;
            }
            if ($exp <= $now) {
                $expiredUsers++;
            } elseif (!$bu || empty($bu['isUnpaidOverdue'])) {
                $activeUsers++;
            }
        }

        $allowed = (int)($r['allowedUsers'] ?? 50);
        $rem = max(0, $allowed - $subscribedCount);

        Http::json([
            'success' => true,
            'reseller' => [
                'id' => $r['id'],
                'name' => $r['name'],
                'email' => $r['email'],
                'allowedUsers' => $allowed,
                'usersCreated' => $subscribedCount,
                'demoUsersCount' => $demoCount,
                'remainingUsers' => $rem,
                'creditsQuota' => $r['creditsQuota'] ?? 1000000,
                'whatsapp' => $r['whatsapp'] ?? '',
                'allowMultiDevice' => !empty($r['allowMultiDevice']),
                'assignedSlots' => Helpers::normalizePlatformSlotNumbers(
                    $settings['platformSlotRouting']['resellerSlots'][(string)$r['id']]
                        ?? ($r['assignedSlots'] ?? [])
                ),
                'perUserSlotCount' => (
                    is_array($settings['platformSlotRouting']['resellerPerUserCount'] ?? null)
                    && array_key_exists((string)$r['id'], $settings['platformSlotRouting']['resellerPerUserCount'])
                )
                    ? $settings['platformSlotRouting']['resellerPerUserCount'][(string)$r['id']]
                    : ($r['perUserSlotCount'] ?? null),
                'allowWinExtensionUnderCutoff' => !empty(
                    $settings['platformSlotRouting']['resellerExtBypass'][(string)$r['id']]['win']
                        ?? ($r['allowWinExtensionUnderCutoff'] ?? false)
                ),
                'allowMacExtensionUnderCutoff' => !empty(
                    $settings['platformSlotRouting']['resellerExtBypass'][(string)$r['id']]['mac']
                        ?? ($r['allowMacExtensionUnderCutoff'] ?? false)
                ),
                'status' => $billingInfo['isSuspended'] ? 'suspended' : ($r['status'] ?? 'active'),
                'rawStatus' => $r['status'] ?? 'active',
                'isOverdue' => $billingInfo['isOverdue'],
                'discount' => $billingInfo['discountAmount'],
                'discountPercent' => $billingInfo['discountPercent'],
                'proRate' => $r['proRate'] ?? null,
                'maxRate' => $r['maxRate'] ?? null,
                'proCredits' => $r['proCredits'] ?? null,
                'maxCredits' => $r['maxCredits'] ?? null,
            ],
            'metrics' => [
                'totalUsers' => $subscribedCount,
                'subscribedUsers' => $subscribedCount,
                'demoUsersCount' => $demoCount,
                'totalAllUsers' => count($myUsers),
                'activeUsers' => $activeUsers,
                'activeDemoUsers' => $activeDemoUsers,
                'onlineUsersNow' => $onlineUsersNow,
                'onlineDemoUsersNow' => $onlineDemoUsersNow,
                'totalOnlineNow' => $onlineUsersNow + $onlineDemoUsersNow,
                'showOnlineStatus' => !array_key_exists('resellerShowOnlineStatus', $settings) || !empty($settings['resellerShowOnlineStatus']),
                'multiDeviceUsers' => $multiDeviceUsers,
                'totalDevicesAllocated' => $totalDevicesAllocated,
                'demoPlans' => $demoCount,
                'pendingUsers' => 0,
                'expiredUsers' => $expiredUsers,
                'graceUsersCount' => $billingInfo['graceUsersCount'],
                'overdueUsersCount' => $billingInfo['overdueUsersCount'],
                'usersToday' => $billingInfo['usersToday'],
                'usersThisWeek' => $billingInfo['usersThisWeek'],
                'isOverdue' => $billingInfo['isOverdue'],
                'proPlans' => ($planCounts['pro'] ?? 0) + ($planCounts['plus'] ?? 0),
                'maxPlans' => ($planCounts['max'] ?? 0) + ($planCounts['ultra'] ?? 0),
                'basicPlans' => $planCounts['basic'] ?? 0,
                'plusPlans' => $planCounts['plus'] ?? 0,
                'quotaLeft' => "$rem / $allowed",
            ],
            'billing' => [
                'rates' => $billingInfo['rates'],
                'planCredits' => $billingInfo['planCredits'],
                'planDurations' => Helpers::getPlanDurations($settings),
                'usersCharges' => $billingInfo['usersCharges'],
                'deletedCharges' => $billingInfo['deletedCharges'],
                'rawTotalCharges' => $billingInfo['rawTotalCharges'],
                'discount' => $billingInfo['totalDiscount'],
                'discountAmount' => $billingInfo['discountAmount'],
                'discountPercent' => $billingInfo['discountPercent'],
                'totalCharges' => $billingInfo['totalCharges'],
                'totalPaid' => $billingInfo['totalPaid'],
                'balanceDue' => $billingInfo['balanceDue'],
                'walletBalance' => $billingInfo['walletBalance'],
                'isOverdue' => $billingInfo['isOverdue'],
                'currency' => 'PKR',
                'usdRate' => (float)($settings['resellerUsdRate'] ?? 300),
                'showOnlineStatus' => !array_key_exists('resellerShowOnlineStatus', $settings) || !empty($settings['resellerShowOnlineStatus']),
                'usdtRate' => (float)($settings['resellerUsdRate'] ?? 300),
            ],
            'bankDetails' => $settings['resellerBankDetails'] ?? $defaults['resellerBankDetails'],
            'broadcast' => $settings['resellerBroadcast'] ?? $defaults['resellerBroadcast'],
        ]);
    }

    private static function changePassword(array $reqReseller): void
    {
        $body = Http::body();
        $currentPassword = $body['currentPassword'] ?? '';
        $newPassword = (string)($body['newPassword'] ?? '');
        if (strlen($newPassword) < 4) {
            Http::json(['error' => 'ValidationError', 'message' => 'New password must be at least 4 characters'], 400);
        }
        $resellers = Db::readResellers();
        foreach ($resellers as $i => $r) {
            if (($r['id'] ?? null) === $reqReseller['id']) {
                if ($currentPassword && !Db::verifyPassword($currentPassword, $r['passwordHash'] ?? '')) {
                    Http::json(['error' => 'InvalidPassword', 'message' => 'Current password does not match'], 400);
                }
                $resellers[$i]['passwordHash'] = Db::hashPassword($newPassword);
                $resellers[$i]['plainPasswordHint'] = $newPassword;
                Db::writeResellers($resellers);
                Http::json(['success' => true, 'message' => 'Password updated successfully']);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
    }

    private static function submitPayment(array $reqReseller): void
    {
        $body = Http::body();
        $paidAmount = (float)($body['amount'] ?? 0);
        if ($paidAmount <= 0) {
            Http::json(['error' => 'ValidationError', 'message' => 'Valid payment amount is required'], 400);
        }
        $payments = Db::readResellerPayments();
        $maxId = 0;
        foreach ($payments as $p) {
            $pid = (int)($p['id'] ?? 0);
            if ($pid > $maxId) {
                $maxId = $pid;
            }
        }
        $nextId = $maxId + 1;

        $proof = $body['proof'] ?? null;
        $proofUrl = null;
        if (is_string($proof) && str_starts_with($proof, 'data:image/')) {
            $validProof = Helpers::decodeValidBase64Image($proof);
            if (!$validProof) {
                Http::json(['error' => 'InvalidImage', 'message' => 'Payment proof must be a valid PNG, JPG, WEBP, or GIF image.'], 400);
            }
            $fileName = "proof-$nextId-" . (int)round(microtime(true) * 1000) . ".{$validProof['ext']}";
            $root = dirname(__DIR__, 2);
            $pubDir = "$root/public/uploads/payments";
            $distDir = "$root/dist/uploads/payments";
            if (!is_dir($pubDir)) @mkdir($pubDir, 0775, true);
            if (!is_dir($distDir)) @mkdir($distDir, 0775, true);
            file_put_contents("$pubDir/$fileName", $validProof['buffer']);
            if (is_dir($distDir)) {
                file_put_contents("$distDir/$fileName", $validProof['buffer']);
            }
            $proofUrl = "/uploads/payments/$fileName";
        } elseif (is_string($proof) && str_starts_with($proof, '/uploads/payments/')) {
            $proofUrl = $proof;
        }

        $payType = strtolower(trim((string)($body['type'] ?? 'dues'))) === 'topup' ? 'topup' : 'dues';
        $rawNote = !empty($body['note']) ? trim((string)$body['note']) : '';
        $finalNote = $payType === 'topup'
            ? ($rawNote !== '' ? "[WALLET TOP-UP] {$rawNote}" : '[WALLET TOP-UP] Advance prepaid wallet top-up')
            : $rawNote;

        $newPayment = [
            'id' => $nextId,
            'resellerId' => $reqReseller['id'],
            'resellerName' => $reqReseller['name'],
            'resellerEmail' => $reqReseller['email'],
            'amount' => $paidAmount,
            'type' => $payType,
            'note' => $finalNote,
            'proof' => $proofUrl,
            'status' => 'pending',
            'createdAt' => Db::isoNow(),
        ];

        array_unshift($payments, $newPayment);
        Db::writeResellerPayments($payments);
        Http::json([
            'success' => true,
            'message' => $payType === 'topup'
                ? 'Wallet Top-Up request submitted! Once Admin approves, balance will be added to your wallet and auto-deducted as you create users.'
                : 'Payment submitted successfully. Admin will verify and update your balance.',
            'payment' => $newPayment,
        ], 201);
    }

    private static function resellerUsersList(array $reqReseller): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $users = $useMysqlFast ? Db::readUsersByResellerMysql((int)$reqReseller['id']) : Db::readUsers();
        $settings = Db::readSettings();
        $currentR = $useMysqlFast ? Db::findResellerByIdMysql((int)$reqReseller['id']) : null;
        if (!$currentR && !$useMysqlFast) {
            $resellers = Db::readResellers();
            foreach ($resellers as $r) {
                if (($r['id'] ?? null) === $reqReseller['id']) {
                    $currentR = $r;
                    break;
                }
            }
        }
        $billing = $currentR ? Helpers::getResellerBillingInfo($currentR, $users, $settings) : null;
        $planCredits = Helpers::getResellerPlanCredits($currentR ?: $reqReseller, $settings);
        $billedMap = [];
        if ($billing) {
            foreach ($billing['myUsers'] as $bu) {
                $billedMap[$bu['id']] = $bu;
            }
        }
        $myUsers = $useMysqlFast ? $users : (Db::getUserIndexes($users)['byResellerId'][(string)$reqReseller['id']] ?? []);
        $onlineMap = self::buildOnlineUsersMap(600);
        $nowMs = (int)round(microtime(true) * 1000);
        $graceMs = 3 * 24 * 60 * 60 * 1000;

        $formatted = [];
        $onlineCount = 0;
        foreach ($myUsers as $u) {
            $uidInt = (int)($u['id'] ?? 0);
            $onRow = ($uidInt > 0 && isset($onlineMap[$uidInt])) ? $onlineMap[$uidInt] : null;
            if ($onRow !== null) {
                $onlineCount++;
            }
            $days = Db::calculateDaysRemaining($u['planExpiresAt'] ?? null);
            $createdMs = !empty($u['createdAt']) ? ((strtotime((string)$u['createdAt']) ?: time()) * 1000) : $nowMs;
            $ageMs = max(0, $nowMs - $createdMs);
            $rawPastGrace = $ageMs > $graceMs;
            $rawHoursLeft = max(0, (int)ceil(($graceMs - $ageMs) / (60 * 60 * 1000)));

            $bu = $billedMap[$u['id']] ?? null;
            $isPaid = $bu ? (bool)$bu['isPaid'] : false;
            $inGracePeriod = $bu ? (bool)$bu['inGracePeriod'] : !$rawPastGrace;
            $isPastGrace = $bu ? (bool)$bu['isPastGrace'] : $rawPastGrace;
            $hoursLeftInGrace = $isPaid ? 0 : ($bu ? $bu['hoursLeftInGrace'] : $rawHoursLeft);
            $rawStatusLow = strtolower((string)($u['status'] ?? 'active'));
            $isAdminSuspended = ($rawStatusLow === 'suspended' || !empty($u['isLocked']))
                && (strtolower((string)($u['suspendedBy'] ?? '')) === 'admin' || !empty($u['suspensionSnapshot']) || !empty($u['isLocked']) || $rawStatusLow === 'suspended');
            $effectiveStatus = $isAdminSuspended
                ? 'admin_suspended'
                : ((!$isPaid && $isPastGrace) ? 'unpaid_suspended' : ($u['status'] ?? 'active'));
            $suspendedReason = is_array($u['suspensionSnapshot'] ?? null)
                ? (string)($u['suspensionSnapshot']['reason'] ?? ($u['lockReason'] ?? 'Suspended by Admin'))
                : (string)($u['lockReason'] ?? 'Suspended by Admin');
            $suspendedAt = is_array($u['suspensionSnapshot'] ?? null)
                ? ($u['suspensionSnapshot']['suspendedAt'] ?? ($u['updatedAt'] ?? null))
                : ($u['updatedAt'] ?? null);
            $uPlan = strtolower((string)($u['plan'] ?? 'pro'));
            $isDemoU = Helpers::isDemoUser($u);
            $maxDevs = Helpers::getUserMaxDevices($u);
            $defTot = $isDemoU
                ? (int)($planCredits['demo'] ?? 2000)
                : (($uPlan === 'max' || $uPlan === 'ultra') ? $planCredits['max'] : $planCredits['pro']);
            $expTsU = !empty($u['planExpiresAt']) ? (strtotime((string)$u['planExpiresAt']) ?: 0) : 0;
            $remSecU = $expTsU > time() ? ($expTsU - time()) : 0;
            if ($isDemoU && $remSecU <= 0 && $effectiveStatus === 'active') {
                $effectiveStatus = 'expired';
            }

            $formatted[] = [
                'id' => $u['id'],
                'name' => $u['name'] ?? '',
                'username' => $u['username'] ?? '',
                'email' => $u['email'] ?? '',
                'plainPasswordHint' => $u['plainPasswordHint'] ?? null,
                'plan' => $isDemoU ? 'demo' : ($u['plan'] ?? 'pro'),
                'isDemo' => $isDemoU,
                'demoHours' => isset($u['demoHours']) ? (float)$u['demoHours'] : ($isDemoU ? 2.0 : null),
                'remainingSeconds' => $remSecU,
                'maxDevices' => $maxDevs,
                'billedDevices' => $bu ? (int)($bu['billedDevices'] ?? $maxDevs) : max($maxDevs, (int)($u['billedDevices'] ?? 1)),
                'planRate' => $bu ? $bu['planRate'] : 0,
                'basePlanRate' => $bu ? ($bu['basePlanRate'] ?? $bu['planRate']) : 0,
                'credits' => (int)($u['credits'] ?? 0),
                'creditsTotal' => (int)($u['creditsTotal'] ?? 0) ?: $defTot,
                'planExpiresAt' => $u['planExpiresAt'] ?? null,
                'daysRemaining' => $days,
                'status' => $effectiveStatus,
                'rawStatus' => $u['status'] ?? 'active',
                'suspendedByAdmin' => $isAdminSuspended,
                'suspendedBy' => $isAdminSuspended ? 'admin' : ($u['suspendedBy'] ?? null),
                'suspendedReason' => $isAdminSuspended ? $suspendedReason : null,
                'suspendedAt' => $isAdminSuspended ? $suspendedAt : null,
                'createdAt' => $u['createdAt'] ?? null,
                'requestedDays' => $u['requestedDays'] ?? null,
                'isPaid' => $isPaid,
                'amountDue' => $bu ? $bu['amountDue'] : 0,
                'inGracePeriod' => $inGracePeriod,
                'isPastGrace' => $isPastGrace,
                'hoursLeftInGrace' => $hoursLeftInGrace,
                'isOnline' => $onRow !== null,
                'lastSeenAt' => $onRow ? $onRow['lastSeenAt'] : null,
                'onlineClientType' => $onRow ? $onRow['clientType'] : null,
                'daysSinceCreation' => (int)floor($ageMs / 86400000),
            ];
        }

        // Always show newest users first so newly created users are immediately visible at the top
        usort($formatted, static function ($a, $b) {
            $ta = !empty($a['createdAt']) ? (strtotime((string)$a['createdAt']) ?: 0) : 0;
            $tb = !empty($b['createdAt']) ? (strtotime((string)$b['createdAt']) ?: 0) : 0;
            if ($ta !== $tb) {
                return $tb <=> $ta;
            }
            return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
        });

        $allowed = (int)($reqReseller['allowedUsers'] ?? 50);
        $subscribedTotal = count(array_filter($formatted, static fn($x) => empty($x['isDemo'])));
        $demoTotal = count($formatted) - $subscribedTotal;
        Http::json([
            'success' => true,
            'users' => $formatted,
            'total' => $subscribedTotal,
            'subscribedTotal' => $subscribedTotal,
            'demoTotal' => $demoTotal,
            'onlineCount' => $onlineCount,
            'totalAll' => count($formatted),
            'allowedUsers' => $allowed,
            'remainingUsers' => max(0, $allowed - $subscribedTotal),
            'isOverdue' => (bool)($billing && $billing['isOverdue']),
            'balanceDue' => $billing ? $billing['balanceDue'] : 0,
            'planCredits' => $planCredits,
            'planDurations' => Helpers::getPlanDurations($settings),
            'rates' => $billing ? $billing['rates'] : null,
        ]);
    }

    private static function generateRandomToken(int $len, string $alphabet): string
    {
        $out = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }

    private static function resellerBulkCreateUsers(array $reqReseller): void
    {
        $body = Http::body();
        $count = max(1, min(50, (int)($body['count'] ?? 5)));
        $plan = (string)($body['plan'] ?? 'pro');
        $rawPrefix = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower(trim((string)($body['emailPrefix'] ?? ''))));
        if ($rawPrefix === '') {
            $rSlug = preg_replace('/[^a-z0-9]/', '', strtolower((string)($reqReseller['name'] ?? 'pf')));
            $rawPrefix = substr($rSlug !== '' ? $rSlug : 'pf', 0, 8);
        } else {
            $rawPrefix = substr($rawPrefix, 0, 14);
        }
        $rawDomain = strtolower(trim((string)($body['emailDomain'] ?? 'gmail.com')));
        $rawDomain = preg_replace('/[^a-z0-9.-]/', '', $rawDomain);
        if ($rawDomain === '' || !str_contains($rawDomain, '.')) {
            $rawDomain = 'gmail.com';
        }
        $useMysqlFast = \App\Database::isEnabled();
        $resellerId = (int)$reqReseller['id'];
        $settings = Db::readSettings();
        $freshResellerMeta = $useMysqlFast ? (Db::findResellerByIdMysql($resellerId) ?: $reqReseller) : $reqReseller;
        if (($freshResellerMeta['status'] ?? '') === 'suspended') {
            Http::json(['error' => 'ResellerSuspended', 'message' => 'Your reseller account has been suspended by administrator.'], 403);
        }

        $planCredits = Helpers::getResellerPlanCredits($freshResellerMeta, $settings);
        $rawPlanLow = strtolower(trim($plan));
        $isDemoPlan = ($rawPlanLow === 'demo');
        $chosenPlan = $isDemoPlan ? 'demo' : ($rawPlanLow === 'max' ? 'max' : 'pro');
        $demoHours = null;
        $nowIso = Db::isoNow();

        $allowed = (int)($freshResellerMeta['allowedUsers'] ?? 50);
        if (!$isDemoPlan) {
            $currentUsersCount = $useMysqlFast
                ? Db::countUsersByResellerMysql($resellerId, true)
                : count(array_filter(
                    Db::getUserIndexes(Db::readUsers())['byResellerId'][(string)$resellerId] ?? [],
                    static fn($u) => !Helpers::isDemoUser($u)
                ));
            if (($currentUsersCount + $count) > $allowed) {
                $left = max(0, $allowed - $currentUsersCount);
                Http::json([
                    'error' => 'QuotaExceeded',
                    'message' => "Cannot generate {$count} subscribed users — only {$left} quota slot(s) remaining out of {$allowed}. Contact Admin to increase quota.",
                ], 403);
            }
        }

        if ($isDemoPlan) {
            $rawDemoHrs = $body['demoHours'] ?? ($body['hours'] ?? 2);
            $demoHours = is_numeric($rawDemoHrs) ? max(0.0005, min(2.0, (float)$rawDemoHrs)) : 2.0;
            $demoSeconds = max(2, (int)round($demoHours * 3600));
            $durationDays = 1;
            $expiresAt = Db::isoNow($demoSeconds);
            $assignedCredits = (int)($planCredits['demo'] ?? 2000);
            $maxDevices = 1;
            $billedDevices = 1;
        } else {
            $durationDays = Helpers::getPlanDurationDays($chosenPlan, $settings);
            $expiresAt = Db::isoNow($durationDays * 86400);
            $assignedCredits = $chosenPlan === 'max' ? (int)$planCredits['max'] : (int)$planCredits['pro'];
            $allowMultiDev = !empty($freshResellerMeta['allowMultiDevice']);
            $rawMaxDev = $body['maxDevices'] ?? ($body['devices'] ?? 1);
            $reqDevices = is_numeric($rawMaxDev) ? max(1, min(5, (int)$rawMaxDev)) : 1;
            if (!$allowMultiDev && $reqDevices > 1) {
                Http::json([
                    'error' => 'MultiDeviceDisabled',
                    'message' => 'Multi-device allocation is disabled for your reseller account (1 Device only).',
                ], 403);
            }
            $maxDevices = $allowMultiDev ? $reqDevices : 1;
            $billedDevices = $maxDevices;
        }

        // Compute pre-creation billing so we can show exact wallet deduction
        $beforeUsers = $useMysqlFast ? Db::readUsersByResellerMysql($resellerId) : Db::readUsers();
        $billingBefore = Helpers::getResellerBillingInfo($freshResellerMeta, $beforeUsers, $settings);
        $walletBefore = (float)($billingBefore['walletBalance'] ?? 0);
        $ratePerUser = $isDemoPlan ? 0.0 : ((float)($billingBefore['rates'][$chosenPlan] ?? ($chosenPlan === 'max' ? 800 : 500)) * $billedDevices);
        $totalBatchCost = $ratePerUser * $count;

        $existingEmails = [];
        $allUsersArr = $useMysqlFast ? null : Db::readUsers();
        if (is_array($allUsersArr)) {
            foreach ($allUsersArr as $eu) {
                $existingEmails[Db::sanitizeEmail((string)($eu['email'] ?? ''))] = true;
            }
        }

        $createdList = [];
        $emailChars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $passChars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

        for ($n = 0; $n < $count; $n++) {
            $cleanEmail = '';
            for ($try = 0; $try < 25; $try++) {
                $randTag = self::generateRandomToken(6, $emailChars);
                $cand = Db::sanitizeEmail("{$rawPrefix}{$randTag}@{$rawDomain}");
                if ($cand === '' || isset($existingEmails[$cand])) {
                    continue;
                }
                if ($useMysqlFast) {
                    $dup = Db::findUserByLoginIdentifierMysql($cand);
                    if ($dup && Db::sanitizeEmail($dup['email'] ?? '') === $cand) {
                        $existingEmails[$cand] = true;
                        continue;
                    }
                }
                $cleanEmail = $cand;
                $existingEmails[$cand] = true;
                break;
            }
            if ($cleanEmail === '') {
                continue;
            }

            $rawPass = self::generateRandomToken(8, $passChars);
            $cleanPass = Helpers::normalizePasswordForEmail($rawPass, $cleanEmail);
            $localPart = explode('@', $cleanEmail)[0] ?? 'user';
            $cleanUsername = preg_replace('/[^a-zA-Z0-9_]/', '', $localPart) ?: ('user' . ($n + 1));

            $nextId = $useMysqlFast ? Db::nextUserIdMysql() : (count($allUsersArr) ? max(array_map(fn($x) => (int)($x['id'] ?? 0), $allUsersArr)) + 1 : 1);
            $newUser = [
                'id' => $nextId,
                'resellerId' => $resellerId,
                'resellerName' => $freshResellerMeta['name'],
                'resellerEmail' => $freshResellerMeta['email'],
                'name' => $cleanUsername,
                'username' => $cleanUsername,
                'email' => $cleanEmail,
                'passwordHash' => Db::hashPassword($cleanPass),
                'plainPasswordHint' => $cleanPass,
                'plan' => $chosenPlan,
                'isDemo' => $isDemoPlan,
                'demoHours' => $demoHours,
                'maxDevices' => $maxDevices,
                'billedDevices' => $billedDevices,
                'credits' => $assignedCredits,
                'creditsTotal' => $assignedCredits,
                'planExpiresAt' => $expiresAt,
                'requestedDays' => $durationDays,
                'daysRemaining' => $durationDays,
                'onboardingAccepted' => true,
                'emailVerified' => true,
                'isLocked' => false,
                'status' => 'active',
                'createdAt' => $nowIso,
                'updatedAt' => $nowIso,
            ];

            Db::unmarkUserDeleted($cleanEmail);
            if ($useMysqlFast) {
                Db::upsertSingleUser($newUser);
            } else {
                $allUsersArr[] = $newUser;
            }

            $createdList[] = [
                'id' => $nextId,
                'email' => $cleanEmail,
                'password' => $cleanPass,
                'plan' => strtoupper($chosenPlan),
                'credits' => $assignedCredits,
                'days' => $isDemoPlan ? ($demoHours . 'h') : ($durationDays . ' Days'),
                'maxDevices' => $maxDevices,
                'expiresAt' => $expiresAt,
            ];
        }

        $actualCount = count($createdList);
        if ($actualCount === 0) {
            Http::json(['success' => false, 'error' => 'GenerationFailed', 'message' => 'Could not generate unique accounts. Please try again.'], 500);
        }

        if ($useMysqlFast) {
            \App\Database::pdo()->prepare('UPDATE resellers SET users_created = users_created + ? WHERE id = ?')
                ->execute([$actualCount, $resellerId]);
        } else {
            Db::writeUsers($allUsersArr);
            $resellers = Db::readResellers();
            foreach ($resellers as $ri => $item) {
                if ((int)($item['id'] ?? 0) === $resellerId) {
                    $resellers[$ri]['usersCreated'] = (int)($resellers[$ri]['usersCreated'] ?? 0) + $actualCount;
                    break;
                }
            }
            Db::writeResellers($resellers);
        }

        // Compute updated wallet & balance due after batch creation
        $afterUsers = $useMysqlFast ? Db::readUsersByResellerMysql($resellerId) : $allUsersArr;
        $billingAfter = Helpers::getResellerBillingInfo($freshResellerMeta, $afterUsers, $settings);
        $walletAfter = (float)($billingAfter['walletBalance'] ?? 0);
        $deductedFromWallet = max(0, $walletBefore - $walletAfter);

        // Clean blank-line gap between every account for 1-click copy & .txt download
        $blocks = [];
        foreach ($createdList as $idx => $item) {
            $num = $idx + 1;
            $blocks[] = "#{$num}\nEmail: {$item['email']}\nPassword: {$item['password']}\nPlan: {$item['plan']} ({$item['days']}) · {$item['credits']} Credits";
        }
        $copyText = implode("\n\n", $blocks) . "\n";

        Http::json([
            'success' => true,
            'message' => "Generated {$actualCount} {$chosenPlan} account(s) successfully!" .
                ($deductedFromWallet > 0 ? (' Rs. ' . number_format($deductedFromWallet) . ' deducted from Wallet Balance.') : ''),
            'count' => $actualCount,
            'created' => $createdList,
            'copyText' => $copyText,
            'batchCost' => $totalBatchCost,
            'deductedFromWallet' => $deductedFromWallet,
            'billing' => [
                'totalCharges' => $billingAfter['totalCharges'],
                'totalPaid' => $billingAfter['totalPaid'],
                'balanceDue' => $billingAfter['balanceDue'],
                'walletBalance' => $walletAfter,
            ],
        ], 201);
    }

    private static function resellerCreateUser(array $reqReseller): void
    {
        $body = Http::body();
        $name = $body['name'] ?? '';
        $username = $body['username'] ?? '';
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        $plan = $body['plan'] ?? 'pro';

        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }

        $cleanEmail = Db::sanitizeEmail($email);
        $cleanPass = Helpers::normalizePasswordForEmail($password, $cleanEmail);
        $useMysqlFast = \App\Database::isEnabled();
        $resellerId = (int)$reqReseller['id'];

        $settings = Db::readSettings();
        $freshResellerMeta = $useMysqlFast ? (Db::findResellerByIdMysql($resellerId) ?: $reqReseller) : $reqReseller;
        $planCredits = Helpers::getResellerPlanCredits($freshResellerMeta, $settings);

        $rawPlanLow = strtolower(trim((string)$plan));
        $isDemoPlan = ($rawPlanLow === 'demo');
        $chosenPlan = $isDemoPlan ? 'demo' : ($rawPlanLow === 'max' ? 'max' : 'pro');
        $demoHours = null;
        $nowIso = Db::isoNow();
        if ($isDemoPlan) {
            $rawDemoHrs = $body['demoHours'] ?? ($body['hours'] ?? 2);
            // Cap reseller demo duration at 2 hours max (default 2h) to prevent abuse
            $demoHours = is_numeric($rawDemoHrs) ? max(0.0005, min(2.0, (float)$rawDemoHrs)) : 2.0;
            $demoSeconds = max(2, (int)round($demoHours * 3600));
            $durationDays = 1;
            $expiresAt = Db::isoNow($demoSeconds);
            $assignedCredits = (int)($planCredits['demo'] ?? 2000);
            $maxDevices = 1;
            $billedDevices = 1;
        } else {
            $durationDays = Helpers::getPlanDurationDays($chosenPlan, $settings);
            $expiresAt = Db::isoNow($durationDays * 86400);
            $assignedCredits = $chosenPlan === 'max' ? (int)$planCredits['max'] : (int)$planCredits['pro'];
            $allowMultiDev = !empty($freshResellerMeta['allowMultiDevice']);
            $rawMaxDev = $body['maxDevices'] ?? ($body['devices'] ?? 1);
            $reqDevices = is_numeric($rawMaxDev) ? max(1, min(5, (int)$rawMaxDev)) : 1;
            if (!$allowMultiDev && $reqDevices > 1) {
                Http::json([
                    'error' => 'MultiDeviceDisabled',
                    'message' => 'Multi-device allocation is disabled for your reseller account (1 Device only). Contact Admin to enable multi-device allocation.',
                ], 403);
            }
            $maxDevices = $allowMultiDev ? $reqDevices : 1;
            $billedDevices = $maxDevices;
        }
        $localPart = explode('@', $cleanEmail)[0] ?? 'user';
        $cleanUsername = $username
            ? Db::sanitizeCredential($username)
            : ($name ? Db::sanitizeCredential($name) : preg_replace('/[^a-zA-Z0-9_]/', '', $localPart));

        $allowed = (int)($reqReseller['allowedUsers'] ?? 50);

        if ($useMysqlFast) {
            $freshReseller = Db::findResellerByIdMysql($resellerId);
            if ($freshReseller && ($freshReseller['status'] ?? '') === 'suspended') {
                Http::json(['error' => 'ResellerSuspended', 'message' => 'Your reseller account has been suspended by administrator.'], 403);
            }

            $existing = Db::findUserByLoginIdentifierMysql($cleanEmail);
            if ($existing && Db::sanitizeEmail($existing['email'] ?? '') === $cleanEmail) {
                Http::json([
                    'success' => false,
                    'error' => 'Conflict',
                    'message' => "A user with email {$cleanEmail} already exists! Duplicate emails cannot be re-added.",
                ], 409);
            }

            if (!$isDemoPlan) {
                $myUsersCount = Db::countUsersByResellerMysql($resellerId, true);
                if ($myUsersCount >= $allowed) {
                    Http::json([
                        'error' => 'QuotaExceeded',
                        'message' => "Your subscribed users quota ($allowed users) is full. Please contact Flow by Pak admin to increase your quota.",
                    ], 403);
                }
            }

            Db::unmarkUserDeleted($cleanEmail);

            $newUser = [
                'id' => Db::nextUserIdMysql(),
                'resellerId' => $resellerId,
                'resellerName' => $reqReseller['name'],
                'resellerEmail' => $reqReseller['email'],
                'name' => $name ? Db::sanitizeCredential($name) : $cleanUsername,
                'username' => $cleanUsername,
                'email' => $cleanEmail,
                'passwordHash' => Db::hashPassword($cleanPass),
                'plainPasswordHint' => $cleanPass,
                'plan' => $chosenPlan,
                'isDemo' => $isDemoPlan,
                'demoHours' => $demoHours,
                'maxDevices' => $maxDevices,
                'billedDevices' => $billedDevices,
                'credits' => $assignedCredits,
                'creditsTotal' => $assignedCredits,
                'planExpiresAt' => $expiresAt,
                'requestedDays' => $durationDays,
                'daysRemaining' => $durationDays,
                'onboardingAccepted' => true,
                'emailVerified' => true,
                'isLocked' => false,
                'status' => 'active',
                'createdAt' => $nowIso,
                'updatedAt' => $nowIso,
            ];

            Db::unmarkUserDeleted($cleanEmail);
            Db::upsertSingleUser($newUser);
            \App\Database::pdo()->prepare('UPDATE resellers SET users_created = users_created + 1 WHERE id = ?')->execute([$resellerId]);

            $safe = $newUser;
            unset($safe['passwordHash']);
            Http::json([
                'success' => true,
                'message' => $isDemoPlan ? "Demo account created for {$demoHours}h (auto-closes on expiry)!" : 'User account created and activated immediately! (3-day grace period for payment is active)',
                'user' => $safe,
            ], 201);
        }

        $users = Db::readUsers();
        $existingIdx = -1;
        foreach ($users as $i => $u) {
            if (Db::sanitizeEmail($u['email'] ?? '') === $cleanEmail) {
                $existingIdx = $i;
                break;
            }
        }
        if ($existingIdx !== -1) {
            Http::json([
                'success' => false,
                'error' => 'Conflict',
                'message' => "A user with email {$cleanEmail} already exists! Duplicate emails cannot be re-added.",
            ], 409);
        }

        if (!$isDemoPlan) {
            $myUsersCount = count(array_filter($users, static fn($u) => ($u['resellerId'] ?? null) === $reqReseller['id'] && !Helpers::isDemoUser($u)));
            if ($myUsersCount >= $allowed && ($existingIdx === -1 || ($users[$existingIdx]['resellerId'] ?? null) !== $reqReseller['id'])) {
                Http::json([
                    'error' => 'QuotaExceeded',
                    'message' => "Your subscribed users quota ($allowed users) is full. Please contact Flow by Pak admin to increase your quota.",
                ], 403);
            }
        }

        $resellers = Db::readResellers();
        foreach ($resellers as $r) {
            if (($r['id'] ?? null) === $reqReseller['id'] && ($r['status'] ?? '') === 'suspended') {
                Http::json(['error' => 'ResellerSuspended', 'message' => 'Your reseller account has been suspended by administrator.'], 403);
            }
        }

        Db::unmarkUserDeleted($cleanEmail);

        if ($existingIdx !== -1) {
            $existing = $users[$existingIdx];
            if (strtolower((string)($existing['status'] ?? '')) === 'suspended' || !empty($existing['isLocked']) || strtolower((string)($existing['suspendedBy'] ?? '')) === 'admin') {
                Http::json(['error' => 'SuspendedByAdmin', 'message' => 'This user account was suspended by Super Admin and cannot be reactivated by reseller. Contact Admin.'], 403);
            }
            $wasSameReseller = ($existing['resellerId'] ?? null) === $reqReseller['id'];
            $existing['resellerId'] = $reqReseller['id'];
            $existing['resellerName'] = $reqReseller['name'];
            $existing['resellerEmail'] = $reqReseller['email'];
            $existing['name'] = $name ? Db::sanitizeCredential($name) : ($existing['name'] ?: $cleanUsername);
            $existing['username'] = $existing['username'] ?: $cleanUsername;
            $existing['email'] = $cleanEmail;
            $existing['passwordHash'] = Db::hashPassword($cleanPass);
            $existing['plainPasswordHint'] = $cleanPass;
            $existing['plan'] = $chosenPlan;
            $existing['isDemo'] = $isDemoPlan;
            $existing['demoHours'] = $demoHours;
            $existing['maxDevices'] = $maxDevices;
            $existing['billedDevices'] = $wasSameReseller ? max($billedDevices, (int)($existing['billedDevices'] ?? 1)) : $billedDevices;
            $existing['credits'] = $assignedCredits;
            $existing['creditsTotal'] = $assignedCredits;
            $existing['planExpiresAt'] = $expiresAt;
            $existing['requestedDays'] = $durationDays;
            $existing['daysRemaining'] = $durationDays;
            $existing['onboardingAccepted'] = true;
            $existing['emailVerified'] = true;
            $existing['isLocked'] = false;
            $existing['lockReason'] = null;
            $existing['lockedAt'] = null;
            $existing['status'] = 'active';
            $existing['updatedAt'] = $nowIso;

            Db::unmarkUserDeleted($cleanEmail, $existing['id']);
            $users[$existingIdx] = $existing;
            Db::writeUsers($users, ['immediate' => true]);

            if (!$wasSameReseller) {
                foreach ($resellers as $ri => $r) {
                    if (($r['id'] ?? null) === $reqReseller['id']) {
                        $resellers[$ri]['usersCreated'] = (int)($r['usersCreated'] ?? 0) + 1;
                        Db::writeResellers($resellers);
                        break;
                    }
                }
            }
            $safe = $existing;
            unset($safe['passwordHash']);
            Http::json([
                'success' => true,
                'message' => $isDemoPlan ? "Demo account activated for {$demoHours}h (auto-closes on expiry)!" : 'User account updated and activated immediately! (3-day grace period for payment is active)',
                'user' => $safe,
            ], 200);
        }

        $newUser = [
            'id' => Db::nextUserId($users),
            'resellerId' => $reqReseller['id'],
            'resellerName' => $reqReseller['name'],
            'resellerEmail' => $reqReseller['email'],
            'name' => $name ? Db::sanitizeCredential($name) : $cleanUsername,
            'username' => $cleanUsername,
            'email' => $cleanEmail,
            'passwordHash' => Db::hashPassword($cleanPass),
            'plainPasswordHint' => $cleanPass,
            'plan' => $chosenPlan,
            'isDemo' => $isDemoPlan,
            'demoHours' => $demoHours,
            'maxDevices' => $maxDevices,
            'billedDevices' => $billedDevices,
            'credits' => $assignedCredits,
            'creditsTotal' => $assignedCredits,
            'planExpiresAt' => $expiresAt,
            'requestedDays' => $durationDays,
            'daysRemaining' => $durationDays,
            'onboardingAccepted' => true,
            'emailVerified' => true,
            'isLocked' => false,
            'status' => 'active',
            'createdAt' => $nowIso,
            'updatedAt' => $nowIso,
        ];

        Db::unmarkUserDeleted($cleanEmail);
        $users[] = $newUser;
        Db::writeUsers($users, ['immediate' => true]);

        foreach ($resellers as $ri => $r) {
            if (($r['id'] ?? null) === $reqReseller['id']) {
                $resellers[$ri]['usersCreated'] = (int)($r['usersCreated'] ?? 0) + 1;
                Db::writeResellers($resellers);
                break;
            }
        }

        $safe = $newUser;
        unset($safe['passwordHash']);
        Http::json([
            'success' => true,
            'message' => $isDemoPlan ? "Demo account created for {$demoHours}h (auto-closes on expiry)!" : 'User account created and activated immediately! (3-day grace period for payment is active)',
            'user' => $safe,
        ], 201);
    }

    private static function resellerUpdateUser(array $reqReseller, int $userId): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $idx = -1;
        if ($useMysqlFast) {
            $user = Db::findUserByIdMysql($userId);
            if (!$user || (int)($user['resellerId'] ?? 0) !== (int)$reqReseller['id']) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found or not owned by you'], 404);
            }
        } else {
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId && ($u['resellerId'] ?? null) === $reqReseller['id']) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === -1) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found or not owned by you'], 404);
            }
            $user = $users[$idx];
        }
        $body = Http::body();
        $resellerId = (int)$reqReseller['id'];
        $freshReseller = $useMysqlFast ? (Db::findResellerByIdMysql($resellerId) ?: $reqReseller) : $reqReseller;
        if (($freshReseller['status'] ?? '') === 'suspended') {
            Http::json(['error' => 'ResellerSuspended', 'message' => 'Your reseller account has been suspended by administrator.'], 403);
        }
        $isLockedByAdmin = (strtolower((string)($user['status'] ?? '')) === 'suspended' || !empty($user['isLocked']))
            && (strtolower((string)($user['suspendedBy'] ?? '')) === 'admin' || !empty($user['suspensionSnapshot']) || !empty($user['isLocked']) || strtolower((string)($user['status'] ?? '')) === 'suspended');
        if ($isLockedByAdmin && (!empty($body['status']) && strtolower((string)$body['status']) !== 'suspended')) {
            Http::json(['error' => 'SuspendedByAdmin', 'message' => 'This account was suspended by Super Admin. Only Super Admin can unsuspend it.'], 403);
        }
        if (!empty($body['addDays']) || array_key_exists('days', $body)) {
            Http::json(['error' => 'Forbidden', 'message' => 'Resellers are not allowed to add or extend days. Only administrator can extend validity.'], 403);
        }
        if (!empty($body['name'])) $user['name'] = Db::sanitizeCredential($body['name']);
        $wasDemoBefore = Helpers::isDemoUser($user);
        $upgradeSummaryMsg = null;
        if (!empty($body['plan'])) {
            $reqPlanLow = strtolower(trim((string)$body['plan']));
            if ($reqPlanLow === 'demo' && !$wasDemoBefore) {
                Http::json(['error' => 'Forbidden', 'message' => 'Paid Pro/Max accounts cannot be downgraded to Demo.'], 403);
            }
            $nextPlan = $reqPlanLow === 'demo' ? 'demo' : ($reqPlanLow === 'max' ? 'max' : 'pro');
            $prevPlan = $wasDemoBefore ? 'demo' : (strtolower((string)($user['plan'] ?? 'pro')) === 'max' ? 'max' : 'pro');
            if ($nextPlan !== $prevPlan) {
                $curSettings = Db::readSettings();
                $planCr = Helpers::getResellerPlanCredits($freshReseller, $curSettings);
                $planDur = Helpers::getPlanDurations($curSettings);
                $proCr = (int)$planCr['pro'];
                $maxCr = (int)$planCr['max'];
                $proDays = max(1, (int)($planDur['pro'] ?? 20));
                $maxDays = max(1, (int)($planDur['max'] ?? 30));
                $nowTs = time();
                $curExpTs = !empty($user['planExpiresAt']) ? (strtotime((string)$user['planExpiresAt']) ?: 0) : 0;

                if ($prevPlan === 'demo' && ($nextPlan === 'pro' || $nextPlan === 'max')) {
                    if ($isLockedByAdmin) {
                        Http::json(['error' => 'SuspendedByAdmin', 'message' => 'This demo account was suspended by Super Admin and cannot be upgraded. Contact Admin.'], 403);
                    }
                    // Enforce subscribed users quota when converting a free Demo into a paid PRO/MAX account
                    $allowed = (int)($freshReseller['allowedUsers'] ?? ($reqReseller['allowedUsers'] ?? 50));
                    $myUsersCount = $useMysqlFast
                        ? Db::countUsersByResellerMysql($resellerId, true)
                        : count(array_filter(is_array($users) ? $users : [], static fn($u) => (int)($u['resellerId'] ?? 0) === $resellerId && !Helpers::isDemoUser($u)));
                    if ($myUsersCount >= $allowed) {
                        Http::json([
                            'error' => 'QuotaExceeded',
                            'message' => "Your subscribed users quota ($allowed users) is full. Please contact Flow by Pak admin to increase your quota.",
                        ], 403);
                    }

                    // Upgrading a Demo trial account to full paid Pro/Max plan
                    $upgDays = $nextPlan === 'max' ? $maxDays : $proDays;
                    $upgCr = $nextPlan === 'max' ? $maxCr : $proCr;
                    $nowIso = Db::isoNow();
                    $user['isDemo'] = false;
                    $user['isSiteTrial'] = false;
                    $user['demoHours'] = null;
                    $user['status'] = 'active';
                    $user['isLocked'] = false;
                    $user['lockReason'] = null;
                    $user['lockedAt'] = null;
                    $user['credits'] = $upgCr;
                    $user['creditsTotal'] = $upgCr;
                    $user['planExpiresAt'] = Db::isoNow($upgDays * 86400);
                    $user['daysRemaining'] = $upgDays;
                    $user['requestedDays'] = $upgDays;
                    $user['createdAt'] = $nowIso;
                    $user['demoUpgradedAt'] = $nowIso;
                    $user['upgradedFromDemo'] = true;
                    $user['maxDevices'] = 1;
                    $user['billedDevices'] = 1;
                    $wasDemoBefore = false;
                    $planLabel = strtoupper($nextPlan);
                    $upgradeSummaryMsg = "Demo upgraded to {$planLabel} (" . number_format($upgCr) . " Credits · {$upgDays} Days)!";
                } elseif ($nextPlan === 'max') {
                    // Upgrading Pro -> Max: top up credits AND add difference days (capped strictly at maxDays)
                    $deltaCr = max(0, $maxCr - $proCr);
                    $user['credits'] = min($maxCr, max(0, (int)($user['credits'] ?? 0)) + $deltaCr);
                    $user['creditsTotal'] = $maxCr;

                    $prevDays = (int)($user['requestedDays'] ?? $proDays);
                    if ($prevDays <= 0 || $prevDays > $maxDays) {
                        $prevDays = $proDays;
                    }
                    $deltaDays = max(0, $maxDays - $prevDays);
                    if ($curExpTs > $nowTs) {
                        $newExpTs = min($curExpTs + ($deltaDays * 86400), $nowTs + ($maxDays * 86400));
                    } else {
                        $newExpTs = $nowTs + ($maxDays * 86400);
                        $user['status'] = 'active';
                    }
                    $remDays = max(1, (int)ceil(($newExpTs - $nowTs) / 86400));
                    $user['planExpiresAt'] = Db::isoNow(max(86400, $newExpTs - $nowTs));
                    $user['daysRemaining'] = $remDays;
                    $user['requestedDays'] = $maxDays;
                } elseif ($nextPlan === 'pro') {
                    // Switching Max -> Pro: adjust credits AND validity days to Pro plan duration
                    $user['credits'] = min($proCr, max(0, (int)($user['credits'] ?? 0)));
                    $user['creditsTotal'] = $proCr;

                    $prevDays = (int)($user['requestedDays'] ?? $maxDays);
                    if ($prevDays <= 0) {
                        $prevDays = $maxDays;
                    }
                    $deltaDays = max(0, $prevDays - $proDays);
                    if ($curExpTs > $nowTs) {
                        $newExpTs = max($nowTs + 86400, min($curExpTs - ($deltaDays * 86400), $nowTs + ($proDays * 86400)));
                        $remDays = max(1, (int)ceil(($newExpTs - $nowTs) / 86400));
                        $user['planExpiresAt'] = Db::isoNow(max(86400, $newExpTs - $nowTs));
                        $user['daysRemaining'] = $remDays;
                    }
                    $user['requestedDays'] = $proDays;
                }
            }
            $user['plan'] = $nextPlan;
        }
        if (!$wasDemoBefore && isset($body['maxDevices']) && is_numeric($body['maxDevices'])) {
            $freshRForDev = $useMysqlFast ? (Db::findResellerByIdMysql((int)$reqReseller['id']) ?: $reqReseller) : $reqReseller;
            $allowMultiDev = !empty($freshRForDev['allowMultiDevice']);
            $curMaxDev = max(1, (int)($user['maxDevices'] ?? 1));
            $nextMaxDev = max(1, min(5, (int)$body['maxDevices']));
            if (!$allowMultiDev && $nextMaxDev > 1 && $nextMaxDev !== $curMaxDev) {
                Http::json([
                    'error' => 'MultiDeviceDisabled',
                    'message' => 'Multi-device allocation is disabled for your reseller account. Contact Admin to enable it.',
                ], 403);
            }
            if ($allowMultiDev || $nextMaxDev === 1) {
                $user['maxDevices'] = $nextMaxDev;
                $user['billedDevices'] = max($nextMaxDev, (int)($user['billedDevices'] ?? 1));
                $curSess = Helpers::normalizeActiveDeviceSessions($user);
                if (count($curSess) > $nextMaxDev) {
                    usort($curSess, static fn(array $a, array $b): int => ((int)($a['lastSeenAt'] ?? 0)) <=> ((int)($b['lastSeenAt'] ?? 0)));
                    $user['activeDeviceSessions'] = array_values(array_slice($curSess, -$nextMaxDev));
                }
            }
        }
        if (!empty($body['status']) && !$isLockedByAdmin) $user['status'] = $body['status'];
        if (!empty($body['password']) && Db::sanitizeCredential($body['password']) !== '') {
            $cleanPass = Helpers::normalizePasswordForEmail($body['password'], (string)($user['email'] ?? ''));
            $user['passwordHash'] = Db::hashPassword($cleanPass);
            $user['plainPasswordHint'] = $cleanPass;
        }
        $user['updatedAt'] = Db::isoNow();
        Db::unmarkUserDeleted((string)($user['email'] ?? ''), $user['id']);
        if ($useMysqlFast) {
            Db::upsertSingleUser($user);
        } else {
            $users[$idx] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }
        Db::invalidateUserMeCache((int)($user['id'] ?? $userId), false);
        $safe = $user;
        unset($safe['passwordHash']);
        Http::json([
            'success' => true,
            'message' => $upgradeSummaryMsg ?: 'User updated successfully',
            'upgradedFromDemo' => $upgradeSummaryMsg !== null,
            'user' => $safe,
        ]);
    }

    private static function resellerDeleteUser(array $reqReseller, int $userId): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $index = -1;
        if ($useMysqlFast) {
            $targetUser = Db::findUserByIdMysql($userId);
            if (!$targetUser || (int)($targetUser['resellerId'] ?? 0) !== (int)$reqReseller['id']) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found or not owned by you'], 404);
            }
        } else {
            $users = Db::readUsers();
            foreach ($users as $i => $u) {
                if ((int)($u['id'] ?? 0) === $userId && ($u['resellerId'] ?? null) === $reqReseller['id']) {
                    $index = $i;
                    break;
                }
            }
            if ($index === -1) {
                Http::json(['error' => 'NotFound', 'message' => 'User not found or not owned by you'], 404);
            }
            $targetUser = $users[$index];
        }
        if (!empty($targetUser['createdAt'])) {
            $createdTime = strtotime((string)$targetUser['createdAt']) ?: time();
            $diffHours = (time() - $createdTime) / 3600;
            if ($diffHours > 72) {
                Http::json([
                    'error' => 'DeletionPeriodExpired',
                    'message' => 'Users can only be deleted within 3 days (72 hours) of creation. Since 3 days have passed, this account is locked. Please contact admin if you need to remove it.',
                ], 403);
            }
        }
        Db::markUserDeleted($targetUser['id'], (string)($targetUser['email'] ?? ''));
        Helpers::purgeActiveClientSessionsForUser($targetUser['id'], (string)($targetUser['email'] ?? ''));
        if ($useMysqlFast) {
            Db::deleteSingleUserMysql($userId);
            $remainingCount = Db::countUsersByResellerMysql((int)$reqReseller['id']);
            if ($remainingCount === 0) {
                \App\Database::pdo()->prepare('UPDATE resellers SET users_created = 0, deleted_charges = 0 WHERE id = ?')->execute([(int)$reqReseller['id']]);
            } else {
                \App\Database::pdo()->prepare('UPDATE resellers SET users_created = ? WHERE id = ?')->execute([$remainingCount, (int)$reqReseller['id']]);
            }
            Http::json(['success' => true, 'message' => 'User deleted and access revoked successfully']);
        } else {
            array_splice($users, $index, 1);
            Db::writeUsers($users, ['immediate' => true]);
            $remainingCount = count(array_filter($users, fn($u) => ($u['resellerId'] ?? null) === $reqReseller['id']));
        }

        $resellers = Db::readResellers();
        foreach ($resellers as $ri => $r) {
            if (($r['id'] ?? null) === $reqReseller['id']) {
                $resellers[$ri]['usersCreated'] = $remainingCount;
                if ($remainingCount === 0) {
                    $resellers[$ri]['deletedCharges'] = 0;
                }
                Db::writeResellers($resellers);
                break;
            }
        }
        Http::json(['success' => true, 'message' => 'User deleted and access revoked successfully']);
    }

    private static function adminResellerAnalytics(): void
    {
        $resellers = Db::readResellers();
        $users = \App\Database::isEnabled() ? Db::readAllResellerUsersMysql() : Db::readUsers();
        $settings = Db::readSettings();

        $totalResellerUsers = 0;
        $totalUsersToday = 0;
        $totalUsersThisWeek = 0;
        $totalOutstandingDues = 0;
        $totalPaidOverall = 0;
        $totalOverdueResellers = 0;
        $resellerAnalytics = [];

        foreach ($resellers as $r) {
            $info = Helpers::getResellerBillingInfo($r, $users, $settings);
            $totalResellerUsers += $info['usersCount'];
            $totalUsersToday += $info['usersToday'];
            $totalUsersThisWeek += $info['usersThisWeek'];
            $totalOutstandingDues += $info['balanceDue'];
            $totalPaidOverall += $info['totalPaid'];
            if ($info['isOverdue']) {
                $totalOverdueResellers++;
            }
            $resellerAnalytics[] = [
                'id' => $r['id'],
                'name' => $r['name'],
                'email' => $r['email'],
                'whatsapp' => $r['whatsapp'] ?? '',
                'status' => $info['isSuspended'] ? 'suspended' : ($r['status'] ?? 'active'),
                'rawStatus' => $r['status'] ?? 'active',
                'isOverdue' => $info['isOverdue'],
                'allowedUsers' => $r['allowedUsers'] ?? 50,
                'usersCreated' => $info['usersCount'],
                'usersToday' => $info['usersToday'],
                'usersThisWeek' => $info['usersThisWeek'],
                'paidUsersCount' => $info['paidUsersCount'],
                'graceUsersCount' => $info['graceUsersCount'],
                'overdueUsersCount' => $info['overdueUsersCount'],
                'rates' => $info['rates'],
                'proRate' => $r['proRate'] ?? null,
                'maxRate' => $r['maxRate'] ?? null,
                'discount' => $info['discountAmount'],
                'discountPercent' => $info['discountPercent'],
                'totalDiscount' => $info['totalDiscount'],
                'totalCharges' => $info['totalCharges'],
                'totalPaid' => $info['totalPaid'],
                'balanceDue' => $info['balanceDue'],
                'createdAt' => $r['createdAt'] ?? null,
                'users' => $info['myUsers'],
            ];
        }

        Http::json([
            'success' => true,
            'summary' => [
                'totalResellers' => count($resellers),
                'totalResellerUsers' => $totalResellerUsers,
                'totalUsersToday' => $totalUsersToday,
                'totalUsersThisWeek' => $totalUsersThisWeek,
                'totalOutstandingDues' => $totalOutstandingDues,
                'totalPaidOverall' => $totalPaidOverall,
                'totalOverdueResellers' => $totalOverdueResellers,
                'date' => Db::isoNow(),
            ],
            'resellers' => $resellerAnalytics,
        ]);
    }

    private static function adminResellerUsers(int $id): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $reseller = $useMysqlFast ? Db::findResellerByIdMysql($id) : null;
        if (!$reseller && !$useMysqlFast) {
            foreach (Db::readResellers() as $r) {
                if ((int)($r['id'] ?? 0) === $id) {
                    $reseller = $r;
                    break;
                }
            }
        }
        if (!$reseller) {
            Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
        }

        $scopedUsers = $useMysqlFast ? Db::readUsersByResellerMysql($id) : Db::readUsers();
        $settings = Db::readSettings();
        $billing = Helpers::getResellerBillingInfo($reseller, $scopedUsers, $settings);

        // Attach credits & deviceSwitchCount from raw user objects and sort newest-first
        $rawMap = [];
        foreach ($scopedUsers as $su) {
            if ((int)($su['resellerId'] ?? 0) === $id) {
                $rawMap[(int)$su['id']] = $su;
            }
        }
        $onlineMap = self::buildOnlineUsersMap(600);
        $onlineUsersCount = 0;
        $usersOut = [];
        foreach ($billing['myUsers'] as $bu) {
            $uidInt = (int)($bu['id'] ?? 0);
            $raw = $rawMap[$uidInt] ?? [];
            $onRow = ($uidInt > 0 && isset($onlineMap[$uidInt])) ? $onlineMap[$uidInt] : null;
            if ($onRow !== null) {
                $onlineUsersCount++;
            }
            $bu['credits'] = (int)($raw['credits'] ?? 0);
            $bu['creditsTotal'] = (int)($raw['creditsTotal'] ?? 0);
            $bu['deviceSwitchCount'] = (int)($raw['deviceSwitchCount'] ?? 0);
            $bu['isLocked'] = !empty($raw['isLocked']);
            $bu['maxDevices'] = max(1, (int)($raw['maxDevices'] ?? 1));
            $bu['activeDevicesCount'] = count(Helpers::normalizeActiveDeviceSessions($raw));
            $bu['isOnline'] = $onRow !== null;
            $bu['lastSeenAt'] = $onRow ? $onRow['lastSeenAt'] : null;
            $bu['onlineClientType'] = $onRow ? $onRow['clientType'] : null;
            $usersOut[] = $bu;
        }
        usort($usersOut, static function ($a, $b) {
            $ta = !empty($a['createdAt']) ? (strtotime((string)$a['createdAt']) ?: 0) : 0;
            $tb = !empty($b['createdAt']) ? (strtotime((string)$b['createdAt']) ?: 0) : 0;
            if ($ta !== $tb) return $tb <=> $ta;
            return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));
        });

        Http::json([
            'success' => true,
            'reseller' => [
                'id' => (int)$reseller['id'],
                'name' => (string)($reseller['name'] ?? ''),
                'email' => (string)($reseller['email'] ?? ''),
                'whatsapp' => (string)($reseller['whatsapp'] ?? ''),
                'allowedUsers' => (int)($reseller['allowedUsers'] ?? 50),
                'allowMultiDevice' => !empty($reseller['allowMultiDevice']),
                'status' => $billing['isSuspended'] ? 'suspended' : ($reseller['status'] ?? 'active'),
                'rawStatus' => (string)($reseller['status'] ?? 'active'),
            ],
            'billing' => [
                'rates' => $billing['rates'],
                'usersCharges' => $billing['usersCharges'],
                'deletedCharges' => $billing['deletedCharges'],
                'rawTotalCharges' => $billing['rawTotalCharges'],
                'totalDiscount' => $billing['totalDiscount'],
                'totalCharges' => $billing['totalCharges'],
                'totalPaid' => $billing['totalPaid'],
                'balanceDue' => $billing['balanceDue'],
                'isOverdue' => $billing['isOverdue'],
                'paidUsersCount' => $billing['paidUsersCount'],
                'graceUsersCount' => $billing['graceUsersCount'],
                'overdueUsersCount' => $billing['overdueUsersCount'],
                'usersCount' => $billing['usersCount'],
                'subscribedUsersCount' => $billing['subscribedUsersCount'] ?? $billing['usersCount'],
                'demoUsersCount' => $billing['demoUsersCount'] ?? 0,
                'onlineUsersCount' => $onlineUsersCount,
            ],
            'users' => $usersOut,
            'total' => $billing['usersCount'],
            'demoTotal' => $billing['demoUsersCount'] ?? 0,
            'totalAll' => count($usersOut),
        ]);
    }

    private static function adminResellerUsersBulkAction(int $resellerId): void
    {
        $body = Http::body();
        $action = strtolower(trim((string)($body['action'] ?? '')));
        if (!in_array($action, ['suspend', 'unsuspend', 'delete'], true)) {
            Http::json(['error' => 'ValidationError', 'message' => 'Action must be suspend, unsuspend, or delete.'], 400);
        }
        $rawIds = $body['userIds'] ?? [];
        if (!is_array($rawIds) || count($rawIds) === 0) {
            Http::json(['error' => 'ValidationError', 'message' => 'Please select at least one user.'], 400);
        }
        $idMap = [];
        foreach ($rawIds as $v) {
            $iv = (int)$v;
            if ($iv > 0) {
                $idMap[$iv] = true;
            }
        }
        if (!$idMap) {
            Http::json(['error' => 'ValidationError', 'message' => 'No valid user IDs provided.'], 400);
        }

        $reason = trim((string)($body['reason'] ?? '')) ?: 'Suspended by Admin (Bulk Action)';
        $nowIso = Db::isoNow();
        $useMysqlFast = \App\Database::isEnabled();
        $affected = 0;

        if ($useMysqlFast) {
            $scopedUsers = Db::readUsersByResellerMysql($resellerId);
            $targets = [];
            foreach ($scopedUsers as $u) {
                $uid = (int)($u['id'] ?? 0);
                if (isset($idMap[$uid]) && (int)($u['resellerId'] ?? 0) === $resellerId) {
                    $targets[] = $u;
                }
            }
            if (!$targets) {
                Http::json(['error' => 'NotFound', 'message' => 'No matching users found for this reseller.'], 404);
            }

            if ($action === 'delete') {
                $pdo = \App\Database::pdo();
                $delIds = [];
                foreach ($targets as $t) {
                    $uid = (int)$t['id'];
                    $delIds[] = $uid;
                    Db::markUserDeleted($uid, (string)($t['email'] ?? ''));
                    Helpers::purgeActiveClientSessionsForUser($uid, (string)($t['email'] ?? ''));
                }
                foreach (array_chunk($delIds, 200) as $chunk) {
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $params = array_merge([$resellerId], $chunk);
                    $pdo->prepare("DELETE FROM users WHERE reseller_id = ? AND id IN ({$ph})")->execute($params);
                }
                $rem = Db::countUsersByResellerMysql($resellerId, true);
                $pdo->prepare('UPDATE resellers SET users_created = ? WHERE id = ?')->execute([$rem, $resellerId]);
                Db::clearCaches();
                $affected = count($delIds);
            } else {
                foreach ($targets as $u) {
                    $uid = (int)$u['id'];
                    if ($action === 'unsuspend') {
                        $u['status'] = 'active';
                        $u['isLocked'] = false;
                        $u['lockReason'] = null;
                        $u['suspendedBy'] = null;
                    } else {
                        $snap = [
                            'reason' => $reason,
                            'suspendedAt' => $nowIso,
                            'lastIp' => (string)($u['lastLoginIp'] ?? ''),
                            'cookieFetches1h' => 0,
                        ];
                        $u['status'] = 'suspended';
                        $u['isLocked'] = true;
                        $u['suspendedBy'] = 'admin';
                        $u['lockReason'] = $reason;
                        $u['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                        $u['activeDeviceSessions'] = [];
                        $u['suspensionSnapshot'] = $snap;
                        $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                        array_unshift($hist, $snap);
                        $u['suspensionHistory'] = array_slice($hist, 0, 5);
                    }
                    $u['updatedAt'] = $nowIso;
                    Db::upsertSingleUser($u);
                    if ($action === 'suspend') {
                        Helpers::purgeActiveClientSessionsForUser($uid, (string)($u['email'] ?? ''));
                    }
                    $affected++;
                }
                Db::clearCaches();
            }
        } else {
            $users = Db::readUsers();
            $nextUsers = [];
            foreach ($users as $u) {
                $uid = (int)($u['id'] ?? 0);
                $match = isset($idMap[$uid]) && (int)($u['resellerId'] ?? 0) === $resellerId;
                if (!$match) {
                    $nextUsers[] = $u;
                    continue;
                }
                if ($action === 'delete') {
                    Db::markUserDeleted($uid, (string)($u['email'] ?? ''));
                    Helpers::purgeActiveClientSessionsForUser($uid, (string)($u['email'] ?? ''));
                    $affected++;
                    continue;
                }
                if ($action === 'unsuspend') {
                    $u['status'] = 'active';
                    $u['isLocked'] = false;
                    $u['lockReason'] = null;
                    $u['suspendedBy'] = null;
                } else {
                    $snap = [
                        'reason' => $reason,
                        'suspendedAt' => $nowIso,
                        'lastIp' => (string)($u['lastLoginIp'] ?? ''),
                        'cookieFetches1h' => 0,
                    ];
                    $u['status'] = 'suspended';
                    $u['isLocked'] = true;
                    $u['suspendedBy'] = 'admin';
                    $u['lockReason'] = $reason;
                    $u['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                    $u['activeDeviceSessions'] = [];
                    $u['suspensionSnapshot'] = $snap;
                    $hist = is_array($u['suspensionHistory'] ?? null) ? $u['suspensionHistory'] : [];
                    array_unshift($hist, $snap);
                    $u['suspensionHistory'] = array_slice($hist, 0, 5);
                    Helpers::purgeActiveClientSessionsForUser($uid, (string)($u['email'] ?? ''));
                }
                $u['updatedAt'] = $nowIso;
                $nextUsers[] = $u;
                $affected++;
            }
            if ($affected === 0) {
                Http::json(['error' => 'NotFound', 'message' => 'No matching users found for this reseller.'], 404);
            }
            Db::writeUsers($nextUsers, ['immediate' => true]);
            if ($action === 'delete') {
                $rem = count(array_filter($nextUsers, static fn($x) => (int)($x['resellerId'] ?? 0) === $resellerId && !Helpers::isDemoUser($x)));
                $resellers = Db::readResellers();
                foreach ($resellers as $ri => $r) {
                    if ((int)($r['id'] ?? 0) === $resellerId) {
                        $resellers[$ri]['usersCreated'] = $rem;
                        Db::writeResellers($resellers);
                        break;
                    }
                }
            }
        }

        $verb = $action === 'delete' ? 'deleted' : ($action === 'unsuspend' ? 'unsuspended' : 'suspended');
        Http::json([
            'success' => true,
            'action' => $action,
            'affected' => $affected,
            'message' => "{$affected} user(s) {$verb} successfully.",
        ]);
    }

    private static function adminClearDues(int $id): void
    {
        $useMysqlFast = \App\Database::isEnabled();
        $resellers = Db::readResellers();
        foreach ($resellers as $i => $r) {
            if ((int)($r['id'] ?? 0) === $id) {
                $scopedUsers = $useMysqlFast ? Db::readUsersByResellerMysql($id) : Db::readUsers();
                $settings = Db::readSettings();
                $billing = Helpers::getResellerBillingInfo($r, $scopedUsers, $settings);

                // Always ceil & never reduce totalPaid below current paid so balanceDue is strictly 0
                $clearedTotalPaid = (int)ceil(max((float)($r['totalPaid'] ?? 0), (float)$billing['totalCharges']));
                $clearedAmount = max(0, $clearedTotalPaid - (float)($r['totalPaid'] ?? 0));

                $resellers[$i]['totalPaid'] = $clearedTotalPaid;
                if (($resellers[$i]['status'] ?? '') === 'suspended') {
                    $resellers[$i]['status'] = 'active';
                }
                $resellers[$i]['duesClearedAt'] = Db::isoNow();

                if ($useMysqlFast) {
                    $pdo = \App\Database::pdo();
                    $pdo->prepare('UPDATE resellers SET total_paid = ?, status = ? WHERE id = ?')
                        ->execute([$clearedTotalPaid, (string)$resellers[$i]['status'], $id]);
                    // Reactivate any user of this reseller stuck in unpaid_suspended status
                    $pdo->prepare("UPDATE users SET status = 'active' WHERE reseller_id = ? AND status = 'unpaid_suspended'")
                        ->execute([$id]);
                    // Mark any pending payment submissions for this reseller as approved so reseller sees clean history
                    $pdo->prepare("UPDATE reseller_payments SET status = 'approved', approved_at = ?, reviewed_by = 'Admin (Clear Dues)' WHERE reseller_id = ? AND status = 'pending'")
                        ->execute([Db::isoNow(), $id]);
                    Db::clearCaches();
                } else {
                    Db::writeResellers($resellers);
                    $usersChanged = false;
                    foreach ($scopedUsers as $ui => $u) {
                        if ((int)($u['resellerId'] ?? 0) === $id && ($u['status'] ?? '') === 'unpaid_suspended') {
                            $scopedUsers[$ui]['status'] = 'active';
                            $usersChanged = true;
                        }
                    }
                    if ($usersChanged) {
                        Db::writeUsers($scopedUsers, ['immediate' => true]);
                    }
                    $payments = Db::readResellerPayments();
                    $payChanged = false;
                    foreach ($payments as $pi => $p) {
                        if ((int)($p['resellerId'] ?? 0) === $id && ($p['status'] ?? '') === 'pending') {
                            $payments[$pi]['status'] = 'approved';
                            $payments[$pi]['approvedAt'] = Db::isoNow();
                            $payments[$pi]['reviewedBy'] = 'Admin (Clear Dues)';
                            $payChanged = true;
                        }
                    }
                    if ($payChanged) {
                        Db::writeResellerPayments($payments);
                    }
                }

                $updatedBilling = Helpers::getResellerBillingInfo($resellers[$i], $scopedUsers, $settings);
                $label = $r['name'] ?: $r['email'];
                $fmtCleared = number_format($clearedAmount);
                $safeR = $resellers[$i];
                unset($safeR['passwordHash']);
                Http::json([
                    'success' => true,
                    'message' => $clearedAmount > 0
                        ? "All dues (Rs. $fmtCleared) cleared for $label! Balance is now Rs. 0 and all users are PAID & ACTIVE."
                        : "Dues verified & cleared for $label! Balance is Rs. 0 and all users are PAID & ACTIVE.",
                    'clearedAmount' => $clearedAmount,
                    'reseller' => $safeR,
                    'billing' => [
                        'totalCharges' => $updatedBilling['totalCharges'],
                        'totalPaid' => $updatedBilling['totalPaid'],
                        'balanceDue' => $updatedBilling['balanceDue'],
                        'isOverdue' => $updatedBilling['isOverdue'],
                        'paidUsersCount' => $updatedBilling['paidUsersCount'],
                        'overdueUsersCount' => $updatedBilling['overdueUsersCount'],
                    ],
                ]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
    }

    private static function adminRecordPayment(int $id): void
    {
        $body = Http::body();
        $payAmount = (float)($body['amount'] ?? 0);
        if ($payAmount <= 0) {
            Http::json(['error' => 'ValidationError', 'message' => 'Valid payment amount is required'], 400);
        }
        $useMysqlFast = \App\Database::isEnabled();
        $resellers = Db::readResellers();
        foreach ($resellers as $i => $r) {
            if ((int)($r['id'] ?? 0) === $id) {
                $newTotalPaid = (int)round((float)($r['totalPaid'] ?? 0) + $payAmount);
                $resellers[$i]['totalPaid'] = $newTotalPaid;
                if (($resellers[$i]['status'] ?? '') === 'suspended') {
                    $resellers[$i]['status'] = 'active';
                }
                if ($useMysqlFast) {
                    \App\Database::pdo()->prepare('UPDATE resellers SET total_paid = ?, status = ? WHERE id = ?')
                        ->execute([$newTotalPaid, (string)$resellers[$i]['status'], $id]);
                    Db::clearCaches();
                } else {
                    Db::writeResellers($resellers);
                }

                $scopedUsers = $useMysqlFast ? Db::readUsersByResellerMysql($id) : Db::readUsers();
                $updatedBilling = Helpers::getResellerBillingInfo($resellers[$i], $scopedUsers, Db::readSettings());
                $label = $r['name'] ?: $r['email'];
                $fmt = number_format($payAmount);
                $remFmt = number_format($updatedBilling['balanceDue']);
                $walFmt = number_format($updatedBilling['walletBalance']);
                $safeR = $resellers[$i];
                unset($safeR['passwordHash']);
                $msgExtra = $updatedBilling['walletBalance'] > 0
                    ? "Prepaid Wallet Balance: Rs. {$walFmt}."
                    : "Remaining due: Rs. {$remFmt}.";
                Http::json([
                    'success' => true,
                    'message' => "Top-Up / Payment of Rs. $fmt recorded for $label! {$msgExtra}",
                    'reseller' => $safeR,
                    'billing' => [
                        'totalCharges' => $updatedBilling['totalCharges'],
                        'totalPaid' => $updatedBilling['totalPaid'],
                        'balanceDue' => $updatedBilling['balanceDue'],
                        'walletBalance' => $updatedBilling['walletBalance'],
                        'isOverdue' => $updatedBilling['isOverdue'],
                    ],
                ]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
    }

    private static function adminResellersList(): void
    {
        $resellers = Db::readResellers();
        $users = \App\Database::isEnabled() ? Db::readAllResellerUsersMysql() : Db::readUsers();
        $settings = Db::readSettings();
        $onlineMap = self::buildOnlineUsersMap(600);

        $formatted = [];
        foreach ($resellers as $r) {
            // Single source of truth: identical billing formula to /api/reseller/me & adminClearDues
            $info = Helpers::getResellerBillingInfo($r, $users, $settings);
            $allowed = (int)($r['allowedUsers'] ?? 50);
            $ridInt = (int)($r['id'] ?? 0);
            $multiDevUsers = 0;
            $totalDevicesAlloc = 0;
            $onlineSubscribed = 0;
            $onlineDemo = 0;
            foreach ($users as $uItem) {
                if ((int)($uItem['resellerId'] ?? 0) !== $ridInt) {
                    continue;
                }
                $uIdInt = (int)($uItem['id'] ?? 0);
                $isOn = ($uIdInt > 0 && isset($onlineMap[$uIdInt]));
                if (Helpers::isDemoUser($uItem)) {
                    if ($isOn) {
                        $onlineDemo++;
                    }
                    continue;
                }
                if ($isOn) {
                    $onlineSubscribed++;
                }
                $uMax = max(1, (int)($uItem['maxDevices'] ?? 1));
                $totalDevicesAlloc += $uMax;
                if ($uMax > 1) {
                    $multiDevUsers++;
                }
            }

            $formatted[] = [
                'id' => $r['id'],
                'name' => $r['name'],
                'email' => $r['email'],
                'addedBy' => !empty($r['addedBy']) ? (string)$r['addedBy'] : 'Admin',
                'plainPasswordHint' => $r['plainPasswordHint'] ?? null,
                'allowedUsers' => $allowed,
                'usersCreated' => $info['usersCount'],
                'demoUsersCount' => $info['demoUsersCount'] ?? 0,
                'onlineUsersCount' => $onlineSubscribed + $onlineDemo,
                'onlineSubscribedCount' => $onlineSubscribed,
                'onlineDemoCount' => $onlineDemo,
                'totalAllUsersCount' => $info['totalAllUsersCount'] ?? $info['usersCount'],
                'remainingUsers' => max(0, $allowed - $info['usersCount']),
                'allowMultiDevice' => !empty($r['allowMultiDevice']),
                'assignedSlots' => Helpers::normalizePlatformSlotNumbers(
                    $settings['platformSlotRouting']['resellerSlots'][(string)$r['id']]
                        ?? ($r['assignedSlots'] ?? [])
                ),
                'perUserSlotCount' => (
                    is_array($settings['platformSlotRouting']['resellerPerUserCount'] ?? null)
                    && array_key_exists((string)$r['id'], $settings['platformSlotRouting']['resellerPerUserCount'])
                )
                    ? $settings['platformSlotRouting']['resellerPerUserCount'][(string)$r['id']]
                    : ($r['perUserSlotCount'] ?? null),
                'allowWinExtensionUnderCutoff' => !empty(
                    $settings['platformSlotRouting']['resellerExtBypass'][(string)$r['id']]['win']
                        ?? ($r['allowWinExtensionUnderCutoff'] ?? false)
                ),
                'allowMacExtensionUnderCutoff' => !empty(
                    $settings['platformSlotRouting']['resellerExtBypass'][(string)$r['id']]['mac']
                        ?? ($r['allowMacExtensionUnderCutoff'] ?? false)
                ),
                'multiDeviceUsers' => $multiDevUsers,
                'totalDevicesAllocated' => $totalDevicesAlloc,
                'extraDevices' => max(0, $totalDevicesAlloc - $info['usersCount']),
                'paidUsersCount' => $info['paidUsersCount'],
                'graceUsersCount' => $info['graceUsersCount'],
                'overdueUsersCount' => $info['overdueUsersCount'],
                'isOverdue' => $info['isOverdue'],
                'creditsQuota' => $r['creditsQuota'] ?? 1000000,
                'whatsapp' => $r['whatsapp'] ?? '',
                'status' => $info['isSuspended'] ? 'suspended' : ($r['status'] ?? 'active'),
                'rawStatus' => $r['status'] ?? 'active',
                'createdAt' => $r['createdAt'] ?? null,
                'discount' => $info['discountAmount'],
                'discountPercent' => $info['discountPercent'],
                'proRate' => $r['proRate'] ?? null,
                'maxRate' => $r['maxRate'] ?? null,
                'proCredits' => $r['proCredits'] ?? null,
                'maxCredits' => $r['maxCredits'] ?? null,
                'planCredits' => $info['planCredits'],
                'rates' => $info['rates'],
                'rawTotalCharges' => $info['rawTotalCharges'],
                'totalDiscount' => $info['totalDiscount'],
                'totalCharges' => $info['totalCharges'],
                'totalPaid' => $info['totalPaid'],
                'balanceDue' => $info['balanceDue'],
                'walletBalance' => $info['walletBalance'],
            ];
        }
        Http::json(['success' => true, 'resellers' => $formatted]);
    }

    private static function adminCreateReseller(): void
    {
        $body = Http::body();
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }
        $cleanEmail = strtolower(trim((string)$email));
        $resellers = Db::readResellers();
        foreach ($resellers as $r) {
            if (strtolower((string)($r['email'] ?? '')) === $cleanEmail) {
                Http::json(['error' => 'Conflict', 'message' => 'Reseller with this email already exists'], 409);
            }
        }
        $maxId = 0;
        foreach ($resellers as $r) {
            $rid = (int)($r['id'] ?? 0);
            if ($rid > $maxId) {
                $maxId = $rid;
            }
        }
        $newReseller = [
            'id' => $maxId + 1,
            'name' => !empty($body['name']) ? trim((string)$body['name']) : (explode('@', $cleanEmail)[0] ?? 'reseller'),
            'email' => $cleanEmail,
            'passwordHash' => Db::hashPassword((string)$password),
            'plainPasswordHint' => (string)$password,
            'allowedUsers' => (int)($body['allowedUsers'] ?? 50) ?: 50,
            'creditsQuota' => (int)($body['creditsQuota'] ?? 1000000) ?: 1000000,
            'usersCreated' => 0,
            'totalPaid' => 0,
            'deletedCharges' => 0,
            'discount' => max(0, (float)($body['discount'] ?? 0)),
            'discountPercent' => max(0, min(100, (float)($body['discountPercent'] ?? 0))),
            'proRate' => (isset($body['proRate']) && $body['proRate'] !== '' && $body['proRate'] !== null) ? (float)$body['proRate'] : null,
            'maxRate' => (isset($body['maxRate']) && $body['maxRate'] !== '' && $body['maxRate'] !== null) ? (float)$body['maxRate'] : null,
            'proCredits' => (isset($body['proCredits']) && $body['proCredits'] !== '' && $body['proCredits'] !== null) ? max(100, (int)$body['proCredits']) : null,
            'maxCredits' => (isset($body['maxCredits']) && $body['maxCredits'] !== '' && $body['maxCredits'] !== null) ? max(100, (int)$body['maxCredits']) : null,
            'whatsapp' => !empty($body['whatsapp']) ? trim((string)$body['whatsapp']) : '',
            'addedBy' => !empty($body['addedBy']) ? substr(trim((string)$body['addedBy']), 0, 60) : 'Admin',
            'allowMultiDevice' => !empty($body['allowMultiDevice']),
            'assignedSlots' => Helpers::normalizePlatformSlotNumbers($body['assignedSlots'] ?? []),
            'perUserSlotCount' => (isset($body['perUserSlotCount']) && $body['perUserSlotCount'] !== '' && $body['perUserSlotCount'] !== null)
                ? max(0, min(50, (int)$body['perUserSlotCount']))
                : null,
            'allowWinExtensionUnderCutoff' => !empty($body['allowWinExtensionUnderCutoff']),
            'allowMacExtensionUnderCutoff' => !empty($body['allowMacExtensionUnderCutoff']),
            'status' => $body['status'] ?? 'active',
            'createdAt' => Db::isoNow(),
        ];
        $resellers[] = $newReseller;
        Db::writeResellers($resellers);
        if (
            !empty($newReseller['assignedSlots'])
            || $newReseller['perUserSlotCount'] !== null
            || !empty($newReseller['allowWinExtensionUnderCutoff'])
            || !empty($newReseller['allowMacExtensionUnderCutoff'])
        ) {
            self::syncResellerRoutingInSettings(
                (int)$newReseller['id'],
                $newReseller['assignedSlots'],
                $newReseller['perUserSlotCount'],
                !empty($newReseller['allowWinExtensionUnderCutoff']),
                !empty($newReseller['allowMacExtensionUnderCutoff'])
            );
        }
        $safe = $newReseller;
        unset($safe['passwordHash']);
        Http::json(['success' => true, 'message' => 'Reseller account created successfully', 'reseller' => $safe], 201);
    }

    private static function adminUpdateReseller(int $id): void
    {
        $resellers = Db::readResellers();
        foreach ($resellers as $i => $r) {
            if ((int)($r['id'] ?? 0) === $id) {
                $body = Http::body();
                if (!empty($body['name'])) $r['name'] = trim((string)$body['name']);
                if (!empty($body['email'])) $r['email'] = strtolower(trim((string)$body['email']));
                if (!empty($body['password']) && trim((string)$body['password']) !== '') {
                    $r['passwordHash'] = Db::hashPassword((string)$body['password']);
                    $r['plainPasswordHint'] = (string)$body['password'];
                }
                if (!empty($body['addAllowedUsers']) && (int)$body['addAllowedUsers'] > 0) {
                    $r['allowedUsers'] = (int)($r['allowedUsers'] ?? 0) + (int)$body['addAllowedUsers'];
                } elseif (array_key_exists('allowedUsers', $body)) {
                    $r['allowedUsers'] = (int)$body['allowedUsers'];
                }
                if (array_key_exists('creditsQuota', $body)) $r['creditsQuota'] = (int)$body['creditsQuota'];
                if (array_key_exists('whatsapp', $body)) $r['whatsapp'] = trim((string)$body['whatsapp']);
                if (array_key_exists('addedBy', $body)) {
                    $rAb = trim((string)$body['addedBy']);
                    $r['addedBy'] = $rAb !== '' ? substr($rAb, 0, 60) : 'Admin';
                }
                if (array_key_exists('allowMultiDevice', $body)) {
                    $r['allowMultiDevice'] = (bool)$body['allowMultiDevice'];
                }
                $routingChanged = false;
                if (array_key_exists('assignedSlots', $body)) {
                    $r['assignedSlots'] = Helpers::normalizePlatformSlotNumbers($body['assignedSlots']);
                    $routingChanged = true;
                }
                if (array_key_exists('perUserSlotCount', $body)) {
                    $rawPu = $body['perUserSlotCount'];
                    $r['perUserSlotCount'] = ($rawPu === null || $rawPu === '') ? null : max(0, min(50, (int)$rawPu));
                    $routingChanged = true;
                }
                if (array_key_exists('allowWinExtensionUnderCutoff', $body)) {
                    $r['allowWinExtensionUnderCutoff'] = (bool)$body['allowWinExtensionUnderCutoff'];
                    $routingChanged = true;
                }
                if (array_key_exists('allowMacExtensionUnderCutoff', $body)) {
                    $r['allowMacExtensionUnderCutoff'] = (bool)$body['allowMacExtensionUnderCutoff'];
                    $routingChanged = true;
                }
                if (!empty($body['status'])) $r['status'] = $body['status'];
                if (array_key_exists('discount', $body)) $r['discount'] = max(0, (float)$body['discount']);
                if (array_key_exists('discountPercent', $body)) $r['discountPercent'] = max(0, min(100, (float)$body['discountPercent']));
                if (array_key_exists('proRate', $body)) $r['proRate'] = ($body['proRate'] === null || $body['proRate'] === '') ? null : (float)$body['proRate'];
                if (array_key_exists('maxRate', $body)) $r['maxRate'] = ($body['maxRate'] === null || $body['maxRate'] === '') ? null : (float)$body['maxRate'];
                if (array_key_exists('proCredits', $body)) $r['proCredits'] = ($body['proCredits'] === null || $body['proCredits'] === '') ? null : max(100, (int)$body['proCredits']);
                if (array_key_exists('maxCredits', $body)) $r['maxCredits'] = ($body['maxCredits'] === null || $body['maxCredits'] === '') ? null : max(100, (int)$body['maxCredits']);
                if (array_key_exists('totalPaid', $body)) $r['totalPaid'] = max(0, (float)$body['totalPaid']);
                if (array_key_exists('deletedCharges', $body)) $r['deletedCharges'] = max(0, (float)$body['deletedCharges']);

                $resellers[$i] = $r;
                Db::writeResellers($resellers);
                if ($routingChanged) {
                    self::syncResellerRoutingInSettings(
                        $id,
                        is_array($r['assignedSlots'] ?? null) ? $r['assignedSlots'] : [],
                        array_key_exists('perUserSlotCount', $r) ? $r['perUserSlotCount'] : null,
                        !empty($r['allowWinExtensionUnderCutoff']),
                        !empty($r['allowMacExtensionUnderCutoff'])
                    );
                }
                $safe = $r;
                unset($safe['passwordHash']);
                Http::json(['success' => true, 'message' => 'Reseller updated successfully', 'reseller' => $safe]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
    }

    private static function adminDeleteReseller(int $id): void
    {
        $resellers = Db::readResellers();
        foreach ($resellers as $i => $r) {
            if ((int)($r['id'] ?? 0) === $id) {
                array_splice($resellers, $i, 1);
                Db::writeResellers($resellers);
                self::syncResellerRoutingInSettings($id, [], null, false, false);
                Http::json(['success' => true, 'message' => 'Reseller deleted permanently']);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Reseller not found'], 404);
    }

    private static function syncResellerRoutingInSettings(
        int $resellerId,
        array $slots,
        $perUserSlotCount,
        bool $allowWinExt,
        bool $allowMacExt
    ): void {
        if ($resellerId <= 0) {
            return;
        }
        $settings = Db::readSettings();
        $defaults = Db::defaultSettings()['platformSlotRouting'];
        $cur = array_merge($defaults, is_array($settings['platformSlotRouting'] ?? null) ? $settings['platformSlotRouting'] : []);
        $key = (string)$resellerId;

        $slotMap = is_array($cur['resellerSlots'] ?? null) ? $cur['resellerSlots'] : [];
        $clean = Helpers::normalizePlatformSlotNumbers($slots);
        if (!empty($clean)) {
            $slotMap[$key] = $clean;
        } else {
            unset($slotMap[$key]);
        }
        $cur['resellerSlots'] = $slotMap;

        $puMap = is_array($cur['resellerPerUserCount'] ?? null) ? $cur['resellerPerUserCount'] : [];
        if ($perUserSlotCount === null || $perUserSlotCount === '') {
            unset($puMap[$key]);
        } else {
            $puMap[$key] = max(0, min(50, (int)$perUserSlotCount));
        }
        $cur['resellerPerUserCount'] = $puMap;

        $bpMap = is_array($cur['resellerExtBypass'] ?? null) ? $cur['resellerExtBypass'] : [];
        if ($allowWinExt || $allowMacExt) {
            $bpMap[$key] = ['win' => $allowWinExt, 'mac' => $allowMacExt];
        } else {
            unset($bpMap[$key]);
        }
        $cur['resellerExtBypass'] = $bpMap;

        $cur['updatedAt'] = Db::isoNow();
        $settings['platformSlotRouting'] = $cur;
        Db::writeSettings($settings);
    }

    private static function adminApprovePayment(int $id, array $admin): void
    {
        $payments = Db::readResellerPayments();
        foreach ($payments as $i => $payment) {
            if ((int)($payment['id'] ?? 0) === $id) {
                if (($payment['status'] ?? '') === 'approved') {
                    Http::json(['error' => 'AlreadyApproved', 'message' => 'Payment has already been approved'], 400);
                }
                $payments[$i]['status'] = 'approved';
                $payments[$i]['approvedAt'] = Db::isoNow();
                $payments[$i]['reviewedBy'] = $admin['email'];
                Db::writeResellerPayments($payments);

                $resellers = Db::readResellers();
                foreach ($resellers as $ri => $reseller) {
                    if (($reseller['id'] ?? null) === ($payment['resellerId'] ?? null)) {
                        $resellers[$ri]['totalPaid'] = (float)($reseller['totalPaid'] ?? 0) + (float)$payment['amount'];
                        Db::writeResellers($resellers);
                        break;
                    }
                }
                $rName = $payment['resellerName'] ?? 'reseller';
                Http::json([
                    'success' => true,
                    'message' => "Payment of Rs. {$payment['amount']} approved and credited to $rName!",
                    'payment' => $payments[$i],
                ]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Payment request not found'], 404);
    }

    private static function adminRejectPayment(int $id, array $admin): void
    {
        $body = Http::body();
        $payments = Db::readResellerPayments();
        foreach ($payments as $i => $payment) {
            if ((int)($payment['id'] ?? 0) === $id) {
                $payments[$i]['status'] = 'rejected';
                $payments[$i]['rejectedReason'] = $body['reason'] ?? 'Payment proof verification failed';
                $payments[$i]['rejectedAt'] = Db::isoNow();
                $payments[$i]['reviewedBy'] = $admin['email'];
                Db::writeResellerPayments($payments);
                Http::json(['success' => true, 'message' => 'Payment request rejected', 'payment' => $payments[$i]]);
            }
        }
        Http::json(['error' => 'NotFound', 'message' => 'Payment request not found'], 404);
    }

    private static function adminEnforceSingleDevice(): void
    {
        $body = Http::body();
        $dryRun = !empty($body['dryRun']);
        $targetResellerId = isset($body['resellerId']) && is_numeric($body['resellerId']) ? (int)$body['resellerId'] : 0;
        $scope = strtolower(trim((string)($body['scope'] ?? ($targetResellerId > 0 ? 'reseller' : 'unauthorized'))));

        $resellers = Db::readResellers();
        $resellerAllowMap = [];
        $resellerNameMap = [];
        foreach ($resellers as $r) {
            if (!is_array($r) || !isset($r['id'])) {
                continue;
            }
            $rid = (int)$r['id'];
            $resellerAllowMap[$rid] = !empty($r['allowMultiDevice']);
            $resellerNameMap[$rid] = (string)($r['name'] ?? ("Reseller #$rid"));
        }

        $useMysqlFast = \App\Database::isEnabled();
        $users = $useMysqlFast
            ? ($targetResellerId > 0 ? Db::readUsersByResellerMysql($targetResellerId) : Db::readAllResellerUsersMysql())
            : Db::readUsers();

        $matched = [];
        $changedJson = false;
        foreach ($users as $i => $u) {
            if (!is_array($u) || empty($u['resellerId'])) {
                continue;
            }
            $rid = (int)$u['resellerId'];
            if ($targetResellerId > 0 && $rid !== $targetResellerId) {
                continue;
            }
            if ($scope === 'unauthorized' && !empty($resellerAllowMap[$rid])) {
                continue;
            }
            $curMax = max(1, (int)($u['maxDevices'] ?? 1));
            if ($curMax <= 1) {
                continue;
            }

            $matched[] = [
                'id' => (int)$u['id'],
                'email' => (string)($u['email'] ?? ''),
                'resellerId' => $rid,
                'resellerName' => $resellerNameMap[$rid] ?? (string)($u['resellerName'] ?? "Reseller #$rid"),
                'previousMaxDevices' => $curMax,
            ];

            if (!$dryRun) {
                // Option A: preserve historical billedDevices while shifting active cap to 1 Device
                $u['maxDevices'] = 1;
                $curSess = Helpers::normalizeActiveDeviceSessions($u);
                if (count($curSess) > 1) {
                    usort($curSess, static fn(array $a, array $b): int => ((int)($a['lastSeenAt'] ?? 0)) <=> ((int)($b['lastSeenAt'] ?? 0)));
                    $u['activeDeviceSessions'] = array_values(array_slice($curSess, -1));
                }
                $u['sessionVersion'] = ((int)($u['sessionVersion'] ?? 1)) + 1;
                $u['updatedAt'] = Db::isoNow();
                if ($useMysqlFast) {
                    Db::upsertSingleUser($u);
                } else {
                    $users[$i] = $u;
                    $changedJson = true;
                }
            }
        }

        if (!$dryRun && !$useMysqlFast && $changedJson) {
            Db::writeUsers($users, ['immediate' => true]);
        }

        $cnt = count($matched);
        Http::json([
            'success' => true,
            'dryRun' => $dryRun,
            'affectedCount' => $cnt,
            'affectedUsers' => array_slice($matched, 0, 100),
            'message' => $dryRun
                ? "Found {$cnt} multi-device reseller user(s) ready to shift to 1 Device."
                : ($cnt > 0
                    ? "Shifted {$cnt} reseller user(s) to 1 Device (historical billing preserved, extra sessions signed out)."
                    : 'No multi-device reseller users matched for shifting.'),
        ]);
    }
}
