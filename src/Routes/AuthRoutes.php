<?php
declare(strict_types=1);

namespace App\Routes;

use App\Db;
use App\Helpers;
use App\Http;
use App\Mailer;

final class AuthRoutes
{
    public static function dispatch(string $method, string $path): bool
    {
        if ($method === 'POST' && $path === '/admin/login') {
            self::adminLogin();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/login', '/user/login'], true)) {
            self::userLogin($path);
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/auth/me', '/user/me'], true)) {
            self::userMe($path);
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/user/change-password', '/auth/change-password'], true)) {
            self::userChangePassword($path);
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/user/change-email', '/auth/change-email'], true)) {
            self::userChangeEmail($path);
            return true;
        }
        if (($method === 'DELETE' && $path === '/user/account') || ($method === 'POST' && $path === '/user/delete-account')) {
            self::userDeleteAccount($path);
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/user/deduct-credits', '/credits/deduct'], true)) {
            self::deductCredits($path);
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/activate-demo', '/user/activate-demo'], true)) {
            self::activateSelfDemo();
            return true;
        }
        if ($method === 'POST' && $path === '/security/tamper-report') {
            self::reportClientTamper($path);
            return true;
        }
        if ($method === 'GET' && $path === '/user/projects') {
            self::getUserProjects($path);
            return true;
        }
        if ($method === 'POST' && $path === '/user/projects') {
            self::saveUserProjects($path);
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/maintenance', '/system/maintenance'], true)) {
            header('Cache-Control: public, max-age=45');
            $settings = Db::readSettings();
            $m = $settings['maintenance'] ?? ['enabled' => false];
            Http::json([
                'success' => true,
                'enabled' => !empty($m['enabled']),
                'message' => $m['message'] ?? 'Extension is unavailable for some hours due to maintenance.',
            ]);
        }
        if ($method === 'POST' && in_array($path, ['/auth/register', '/user/register'], true)) {
            self::register();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/verify-signup', '/user/verify-signup'], true)) {
            self::verifySignup();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/resend-signup-code', '/user/resend-signup-code'], true)) {
            self::resendSignupCode();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/forgot-password', '/user/forgot-password'], true)) {
            self::forgotPassword();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/reset-password', '/user/reset-password'], true)) {
            self::resetPassword();
            return true;
        }
        if ($method === 'POST' && in_array($path, ['/auth/logout', '/user/logout'], true)) {
            self::revokeTokenSession();
            Helpers::clearActiveClientSession();
            Http::json(['success' => true, 'message' => 'Logged out']);
        }
        if ($method === 'GET' && in_array($path, ['/stats/public', '/public-stats'], true)) {
            header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
            $baseEpoch = 1772323200; // 1772323200000 ms
            $hoursPassed = max(0, (int)floor((time() - $baseEpoch) / 3600));
            $totalUsers = 14250 + $hoursPassed * 120;
            $totalVideos = 185400 + $hoursPassed * 520;
            $totalImages = 342800 + $hoursPassed * 980;
            Http::json([
                'totalUsers' => $totalUsers,
                'totalVideos' => $totalVideos,
                'totalImages' => $totalImages,
                'totalGenerations' => $totalVideos + $totalImages,
            ]);
        }
        if (in_array($path, ['/user/accept-onboarding', '/accept-onboarding'], true)) {
            $token = Helpers::getBearerToken();
            if ($token) {
                $payload = Db::verifyToken($token);
                if ($payload) {
                    if (\App\Database::isEnabled()) {
                        $u = Db::findUserByTokenMysql(
                            isset($payload['userId']) ? (string)$payload['userId'] : null,
                            Db::sanitizeEmail($payload['email'] ?? '')
                        );
                        if ($u && empty($u['onboardingAccepted'])) {
                            $u['onboardingAccepted'] = true;
                            $u['updatedAt'] = Db::isoNow();
                            Db::upsertSingleUser($u);
                        }
                    } else {
                        $users = Db::readUsers();
                        $u = Helpers::findUserByTokenPayload($users, $payload);
                        if ($u && empty($u['onboardingAccepted'])) {
                            foreach ($users as $i => $item) {
                                if (($item['id'] ?? null) === ($u['id'] ?? null)) {
                                    $users[$i]['onboardingAccepted'] = true;
                                    Db::writeUsers($users);
                                    break;
                                }
                            }
                        }
                    }
                }
            }
            Http::json(['success' => true, 'onboardingAccepted' => true]);
        }
        if (in_array($path, ['/user/dashboard-heartbeat', '/dashboard-heartbeat'], true)) {
            Http::json(['ok' => true, 'timestamp' => (int)round(microtime(true) * 1000)]);
        }
        if ($method === 'GET' && in_array($path, ['/user/subscription-state', '/subscription-state'], true)) {
            self::subscriptionState();
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/user/free-quota', '/free-quota'], true)) {
            if (Helpers::isRequestFlowLocked()) {
                Http::json([
                    'enforced' => true, 'exhausted' => true, 'used' => 5, 'limit' => 5,
                    'remaining' => 0, 'windowHours' => 6, 'resetAt' => null,
                    'creditsUsed' => 0, 'creditsLimit' => 0, 'creditsRemaining' => 0,
                    'remainingCredits' => 0, 'totalCredits' => 0, 'isPro' => false,
                ]);
            }
            Http::json(['remainingCredits' => 25000, 'totalCredits' => 25000, 'isPro' => true]);
        }
        if ($path === '/user/consume-flow-credit') {
            if (Helpers::isRequestFlowLocked()) {
                Http::json([
                    'ok' => false, 'quotaExhausted' => true, 'creditsRemaining' => 0,
                    'error' => 'BasicPlanLocked', 'message' => 'AI Tools are locked on Basic Plan. Please upgrade your plan.',
                ], 403);
            }
            Http::json(['success' => true, 'remainingCredits' => 24900]);
        }
        if ($path === '/user/orders') {
            Http::json(['success' => true, 'orders' => []]);
        }
        if ($path === '/user/card-waitlist') {
            Http::json(['success' => true, 'message' => 'Added to waitlist']);
        }
        if ($path === '/user/refund-requests') {
            Http::json(['success' => true, 'message' => 'Refund request received']);
        }
        if ($path === '/payments/checkout-disabled') {
            Http::json(['disabled' => false]);
        }
        if ($path === '/support/tickets') {
            Http::json(['success' => true, 'message' => 'Ticket received']);
        }
        if ($path === '/flow-browser/downloads') {
            Http::json(['success' => true, 'downloads' => []]);
        }
        if ($path === '/flow-browser/upload') {
            Http::json(['success' => true, 'url' => '/placeholder.png']);
        }
        if ($path === '/flow-auto-login/pairing') {
            if (Helpers::isRequestFlowLocked()) {
                Http::json(['success' => false, 'paired' => false, 'error' => 'not_available', 'message' => 'Flow Auto Login requires an active paid plan.'], 403);
            }
            Http::json(['success' => true, 'paired' => true, 'token' => 'demo-pair-token']);
        }
        if ($path === '/teams/mine') {
            Http::json(['success' => true, 'team' => null]);
        }
        if ($path === '/teams/invite/email') {
            Http::json(['success' => true]);
        }
        if (in_array($path, ['/auth/verify-email', '/auth/verify-existing-email'], true)) {
            Http::json(['success' => true, 'verified' => true]);
        }
        if (in_array($path, ['/auth/resend-verification', '/auth/resend-verification-auth'], true)) {
            Http::json(['success' => true, 'message' => 'Verification code sent']);
        }
        if (in_array($path, ['/auth/verify-email-change', '/auth/update-profile'], true)) {
            Http::json(['success' => true]);
        }
        if ($path === '/auth/signout') {
            self::revokeTokenSession();
            Helpers::clearActiveClientSession();
            Http::json(['success' => true]);
        }
        if ($method === 'GET' && $path === '/user/notifications') {
            header('Cache-Control: private, max-age=180');
            Http::json(['success' => true, 'notifications' => [], 'unread' => 0]);
        }
        if ($path === '/user/notifications/read') {
            Http::json(['success' => true, 'unread' => 0]);
        }
        if ($method === 'GET' && $path === '/announcement') {
            header('Cache-Control: public, max-age=60');
            $settings = Db::readSettings();
            $enabled = !empty($settings['broadcast']['enabled']);
            Http::json([
                'enabled' => $enabled,
                'text' => $enabled ? (string)($settings['broadcast']['message'] ?? '') : '',
                'announcement' => $enabled ? ($settings['broadcast'] ?? null) : null,
            ]);
        }

        return false;
    }

    private static function revokeTokenSession(): void
    {
        $token = Helpers::getBearerToken();
        if (!$token) {
            return;
        }
        $payload = Db::verifyToken($token);
        if (!$payload) {
            return;
        }
        $tokenSid = trim((string)($payload['sid'] ?? ''));
        $applyRevoke = static function (array &$u) use ($tokenSid): void {
            $sessions = Helpers::normalizeActiveDeviceSessions($u);
            if ($tokenSid !== '' && !empty($sessions)) {
                $sessions = array_values(array_filter($sessions, static fn(array $s): bool => ($s['sid'] ?? '') !== $tokenSid));
                $u['activeDeviceSessions'] = $sessions;
                if (empty($sessions)) {
                    $u['sessionVersion'] = (int)($u['sessionVersion'] ?? 1) + 1;
                    $u['sessionLoggedOut'] = true;
                }
            } else {
                $u['activeDeviceSessions'] = [];
                $u['sessionVersion'] = (int)($u['sessionVersion'] ?? 1) + 1;
                $u['resetSessionFloor'] = $u['sessionVersion'];
                $u['sessionLoggedOut'] = true;
            }
            $u['singleDeviceEnforced'] = true;
            $u['updatedAt'] = Db::isoNow();
        };

        if (\App\Database::isEnabled()) {
            $target = Db::findUserByTokenMysql(
                isset($payload['userId']) ? (string)$payload['userId'] : null,
                Db::sanitizeEmail($payload['email'] ?? '')
            );
            if ($target) {
                $applyRevoke($target);
                Db::upsertSingleUser($target);
            }
            return;
        }
        $users = Db::readUsers(true);
        $target = Helpers::findUserByTokenPayload($users, $payload);
        if (!$target) {
            return;
        }
        foreach ($users as $i => $u) {
            if (($u['id'] ?? null) === ($target['id'] ?? null) && Db::sanitizeEmail($u['email'] ?? '') === Db::sanitizeEmail($target['email'] ?? '')) {
                $applyRevoke($users[$i]);
                Db::writeUsers($users, ['immediate' => true]);
                break;
            }
        }
    }

    private static function adminLogin(): void
    {
        $body = Http::body();
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }
        $cleanEmail = strtolower(trim((string)$email));
        $cleanPassword = trim((string)$password);
        $admin = Db::verifyAdminCredentials($cleanEmail, $cleanPassword);
        if ($admin) {
            $token = Db::generateToken(['email' => $admin['email'], 'role' => 'admin', 'name' => $admin['name'] ?? 'Flow by Pak Administrator']);
            Http::json([
                'success' => true,
                'token' => $token,
                'admin' => $admin,
            ]);
        }
        Http::json(['error' => 'InvalidCredentials', 'message' => 'Invalid admin email or password'], 401);
    }

    private static function userLogin(string $path): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $settings = Db::readSettings();
        if (!empty($settings['maintenance']['enabled'])) {
            Http::json([
                'success' => false,
                'maintenance' => true,
                'error' => $settings['maintenance']['message'] ?? 'Platform is currently undergoing scheduled maintenance.',
            ], 503);
        }

        $body = Http::body();
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        $deviceId = $body['deviceId'] ?? '';
        $fingerprint = $body['fingerprint'] ?? '';

        $origin = Http::header('origin');
        $isExtLoginRequest = ($path === '/user/login')
            || str_starts_with($origin, 'chrome-extension://')
            || !empty($body['clientApp']);

        $loginClientApp = strtolower(trim((string)($body['clientApp'] ?? '')));
        if ($isExtLoginRequest && $loginClientApp !== 'social_pak_ext') {
            $range = Helpers::getAllowedExtVersionRange($settings);
            $minVer = $range['min'];
            $maxVer = $range['max'];
            if (!Helpers::isExtVersionAllowed(null, $settings)) {
                $normClient = Helpers::normalizeExtVersionString(Helpers::getPakFlowExtVersionString(), '0.0');
                $isAboveMax = version_compare($normClient, $maxVer, '>');
                $verLabel = ($minVer === $maxVer) ? "v{$maxVer}" : "v{$minVer}–v{$maxVer}";
                Http::json([
                    'success' => false,
                    'outdatedExtension' => true,
                    'versionMismatch' => $isAboveMax,
                    'forceLogout' => !$isAboveMax,
                    'minVersion' => $isAboveMax ? '' : $minVer,
                    'latestVersion' => $isAboveMax ? '' : $maxVer,
                    'requiredVersion' => $maxVer,
                    'downloadUrl' => '/downloads/latest',
                    'error' => 'Extension Update Required',
                    'message' => "Please download and install the official PakFlow Extension ({$verLabel}) from your user panel.",
                ], 403);
            }
        }

        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }

        $useMysqlFast = \App\Database::isEnabled();
        $users = null;
        $index = -1;
        if ($useMysqlFast) {
            $user = Db::findUserByLoginIdentifierMysql($email);
            if (!$user) {
                Http::json(['error' => 'InvalidCredentials', 'message' => 'Invalid email or password'], 401);
            }
        } else {
            $users = Db::readUsers(true);
            $index = Helpers::findUserIndexByLoginIdentifier($users, $email);
            if ($index === -1) {
                Http::json(['error' => 'InvalidCredentials', 'message' => 'Invalid email or password'], 401);
            }
            $user = $users[$index];
        }
        $passwordValid = Db::verifyPassword(
            $password,
            $user['passwordHash'] ?? '',
            (string)($user['plainPasswordHint'] ?? ''),
            (string)($user['email'] ?? '')
        );
        if (!$passwordValid) {
            Http::json(['error' => 'InvalidCredentials', 'message' => 'Invalid email or password'], 401);
        }

        $isDemoAccount = Helpers::isDemoUser($user);
        if ($isDemoAccount && Helpers::isUserPlanExpired($user)) {
            if (($user['status'] ?? '') !== 'expired') {
                $user['status'] = 'expired';
                $user['updatedAt'] = Db::isoNow();
                if ($useMysqlFast) {
                    Db::upsertSingleUser($user);
                } elseif ($index >= 0 && is_array($users)) {
                    $users[$index] = $user;
                    Db::writeUsers($users, ['immediate' => true]);
                }
            }
            Http::json([
                'success' => false,
                'expired' => true,
                'demoExpired' => true,
                'forceLogout' => true,
                'error' => 'Demo Expired',
                'message' => 'Your demo time has ended. Please contact us to activate a Pro or Max plan.',
            ], 403);
        }

        if ($isExtLoginRequest && Helpers::isUserPlanExpired($user)) {
            Http::json([
                'success' => false,
                'expired' => true,
                'forceLogout' => true,
                'error' => 'Plan Expired',
                'message' => 'Your access plan has expired. Please renew your plan.',
            ], 403);
        }

        if ($isExtLoginRequest && Helpers::isPlanBasicOrLocked($user['plan'] ?? 'basic')) {
            Helpers::recordActiveClientSession($user);
            Http::json([
                'success' => false,
                'flowLocked' => true,
                'error' => 'Basic Plan Locked',
                'message' => 'Basic Plan par extension nahi chalegi. Please upgrade your plan to Plus or Max.',
            ], 403);
        }

        if (!empty($user['isLocked']) || ($user['status'] ?? '') === 'locked') {
            $user['isLocked'] = false;
            if (($user['status'] ?? '') === 'locked') {
                $user['status'] = 'active';
            }
            $user['lockReason'] = null;
            $user['lockedAt'] = null;
        }

        if (($user['status'] ?? '') === 'suspended') {
            Http::json(Helpers::buildAdminSuspendedPayload(), 403);
        }

        // Enforce Android Mobile App Mandatory Force Update (when Admin enables Force Update)
        $mobPlat = Helpers::detectClientPlatform(Helpers::getPakFlowExtVersionString());
        if ($mobPlat['clientType'] === 'android') {
            $mobCfg = is_array($settings['mobileApp'] ?? null) ? $settings['mobileApp'] : [];
            $mobLatest = ltrim(trim((string)($mobCfg['version'] ?? '')), 'vV');
            $mobCur = ltrim(trim((string)($mobPlat['desktopVersion'] ?? '0')), 'vV');
            if (!empty($mobCfg['forceUpdate']) && $mobLatest !== '' && version_compare($mobCur, $mobLatest, '<')) {
                $mobDl = trim((string)($mobCfg['downloadUrl'] ?? '/downloads/mobile-app')) ?: '/downloads/mobile-app';
                Http::json([
                    'success' => false,
                    'mobileUpdateRequired' => true,
                    'latestAppVersion' => $mobLatest,
                    'downloadUrl' => $mobDl,
                    'error' => 'MobileAppUpdateRequired',
                    'message' => "PakFlow Android v{$mobLatest} is required. Please update the app to continue.",
                ], 403);
            }
        }

        // Enforce Per-User Personal Cooldown Period (set by Admin in Monitor)
        $uCdUntil = (int)($user['cooldownUntilTs'] ?? 0);
        if ($uCdUntil > time()) {
            $remSec = max(1, $uCdUntil - time());
            $remHr = intdiv($remSec, 3600);
            $remMin = intdiv($remSec % 3600, 60);
            $remS = $remSec % 60;
            $waitTxt = $remHr > 0
                ? ($remMin > 0 ? "{$remHr}h {$remMin}m" : "{$remHr}h")
                : ($remMin > 0 ? "{$remMin}m {$remS}s" : "{$remS}s");
            Http::json([
                'success' => false,
                'error' => 'LoginCooldownActive',
                'userCooldownActive' => true,
                'cooldownRemainingSec' => $remSec,
                'cooldownUntilTs' => $uCdUntil,
                'message' => "Your account is in a temporary cooldown period. Please try again in {$waitTxt}.",
            ], 429);
        }

        // Enforce Admin "Force Logout All" Login Cooldown Timer (if active)
        $flCooldown = is_array($settings['forceLogoutCooldown'] ?? null) ? $settings['forceLogoutCooldown'] : null;
        if ($flCooldown && !empty($flCooldown['untilTs'])) {
            $cdUntil = (int)$flCooldown['untilTs'];
            $cdNow = time();
            if ($cdUntil > $cdNow) {
                $cdScope = strtolower((string)($flCooldown['scope'] ?? 'all'));
                $cdStart = (int)($flCooldown['startedAt'] ?? 0);
                $userFlAt = (int)($user['forcedLogoutAt'] ?? 0);
                $applies = ($cdScope === 'all') || ($userFlAt > 0 && $userFlAt >= ($cdStart - 5));
                if ($applies) {
                    $remSec = max(1, $cdUntil - $cdNow);
                    $remMin = intdiv($remSec, 60);
                    $remS = $remSec % 60;
                    $waitTxt = $remMin > 0 ? "{$remMin}m {$remS}s" : "{$remS}s";
                    Http::json([
                        'success' => false,
                        'error' => 'LoginCooldownActive',
                        'cooldownRemainingSec' => $remSec,
                        'message' => "System security refresh in progress. Please login again in {$waitTxt}.",
                    ], 429);
                }
            }
        }

        if (!empty($user['resellerId'])) {
            $rid = (int)$user['resellerId'];
            $r = null;
            if ($useMysqlFast) {
                $r = Db::findResellerByIdMysql($rid);
            } else {
                $resellers = Db::readResellers();
                foreach ($resellers as $rx) {
                    if ((int)($rx['id'] ?? 0) === $rid) {
                        $r = $rx;
                        break;
                    }
                }
            }
            if ($r) {
                $scopedUsers = $useMysqlFast ? Db::readUsersByResellerMysql($rid) : $users;
                $billing = Helpers::getResellerBillingInfo($r, $scopedUsers, $settings);
                $billedUser = null;
                foreach ($billing['myUsers'] as $bu) {
                    if (($bu['id'] ?? null) === ($user['id'] ?? null)) {
                        $billedUser = $bu;
                        break;
                    }
                }
                if ($billedUser && !empty($billedUser['isUnpaidOverdue'])) {
                    Http::json([
                        'error' => 'ResellerUnpaid',
                        'message' => 'your reseller has not paid',
                        'detailedMessage' => 'Your account is temporarily suspended because your reseller has an unpaid balance after the 3-day grace period. Please contact your reseller.',
                    ], 403);
                }
                if (($r['status'] ?? '') === 'suspended' && (!$billedUser || empty($billedUser['isPaid']))) {
                    Http::json([
                        'error' => 'ResellerSuspended',
                        'message' => 'your reseller has not paid',
                        'detailedMessage' => 'Your account is temporarily suspended because your reseller account is inactive. Please contact your reseller.',
                    ], 403);
                }
            }
        }

        $explicitDeviceId = trim((string)($deviceId ?: $fingerprint ?: Http::header('x-device-id')));
        $uaKey = Helpers::getClientUaKey();
        $currentDeviceId = $explicitDeviceId !== ''
            ? $explicitDeviceId
            : trim((string)(Http::header('user-agent') ?: 'device_unknown'));
        $isSocialExtLogin = $isExtLoginRequest && $loginClientApp === 'social_pak_ext';
        $isFlowExtLogin = $isExtLoginRequest && !$isSocialExtLogin;
        $currentIp = Helpers::getClientIp();

        $user['deviceSwitchCount'] = (int)($user['deviceSwitchCount'] ?? 0);
        $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1);
        $maxDevices = Helpers::getUserMaxDevices($user);
        $sessions = Helpers::normalizeActiveDeviceSessions($user);
        $nowTs = time();

        // Migrate legacy single-device slot on first multi-device login check so an active browser tab is recognized
        if (empty($sessions) && empty($user['sessionLoggedOut'])) {
            $legacyDev = trim((string)($user['activeWebDeviceId'] ?? ($user['activeDeviceId'] ?? '')));
            if ($legacyDev !== '' && $legacyDev === $currentDeviceId) {
                $sessions[] = [
                    'deviceId' => $legacyDev,
                    'sid' => 'sid_' . substr(hash('sha256', $legacyDev . ':' . $user['id'] . ':' . $user['sessionVersion']), 0, 16),
                    'ip' => trim((string)($user['lastLoginIp'] ?? $currentIp)),
                    'uaKey' => $uaKey,
                    'loginAt' => $nowTs,
                    'lastSeenAt' => $nowTs,
                ];
            }
        }

        // Match existing active device:
        // 1) Exact same deviceId (all Chrome tabs + bridged Extension inside the same Chrome profile share pakflow_device_id!)
        // 2) Extension popup login without explicit deviceId on the exact same IP + Browser UA as an active Chrome session
        $matchedIdx = -1;
        foreach ($sessions as $si => $sItem) {
            if (($sItem['deviceId'] ?? '') === $currentDeviceId) {
                $matchedIdx = $si;
                break;
            }
        }
        if ($matchedIdx === -1 && $isExtLoginRequest && $explicitDeviceId === '') {
            foreach ($sessions as $si => $sItem) {
                if (!empty($sItem['uaKey']) && $sItem['uaKey'] === $uaKey) {
                    $matchedIdx = $si;
                    $currentDeviceId = (string)$sItem['deviceId'];
                    break;
                }
            }
        }

        if ($isSocialExtLogin) {
            $user['activeSocialExtDeviceId'] = $currentDeviceId;
            $sid = !empty($sessions) ? (string)$sessions[count($sessions) - 1]['sid'] : ('sid_' . bin2hex(random_bytes(8)));
            if (empty($sessions)) {
                $sessions[] = [
                    'deviceId' => $currentDeviceId,
                    'sid' => $sid,
                    'ip' => $currentIp,
                    'uaKey' => $uaKey,
                    'loginAt' => $nowTs,
                    'lastSeenAt' => $nowTs,
                ];
            }
        } elseif ($matchedIdx >= 0) {
            // Same Chrome profile / already-active device: refresh in-place, NEVER bump sessionVersion or log out sibling tabs!
            $sid = (string)$sessions[$matchedIdx]['sid'];
            $sessions[$matchedIdx]['ip'] = $currentIp;
            $sessions[$matchedIdx]['uaKey'] = $uaKey;
            $sessions[$matchedIdx]['lastSeenAt'] = $nowTs;
            if ($isFlowExtLogin) {
                $user['activeFlowExtDeviceId'] = $currentDeviceId;
                $user['activeExtDeviceId'] = $currentDeviceId;
            } else {
                $user['activeWebDeviceId'] = $currentDeviceId;
            }
            $user['activeDeviceId'] = $currentDeviceId;
        } else {
            // Brand-new device login: allow up to $maxDevices simultaneously; if full, silently evict oldest device(s)
            $sid = 'sid_' . bin2hex(random_bytes(8));
            if (!empty($sessions) || !empty($user['activeDeviceId'])) {
                $user['deviceSwitchCount'] += 1;
            }
            if (count($sessions) >= $maxDevices) {
                usort($sessions, static function (array $a, array $b): int {
                    $la = (int)($a['lastSeenAt'] ?? ($a['loginAt'] ?? 0));
                    $lb = (int)($b['lastSeenAt'] ?? ($b['loginAt'] ?? 0));
                    return $la <=> $lb;
                });
                $keepCount = max(0, $maxDevices - 1);
                $sessions = $keepCount > 0 ? array_slice($sessions, -$keepCount) : [];
                if ($maxDevices === 1) {
                    $user['sessionVersion'] += 1;
                }
            }
            $sessions[] = [
                'deviceId' => $currentDeviceId,
                'sid' => $sid,
                'ip' => $currentIp,
                'uaKey' => $uaKey,
                'loginAt' => $nowTs,
                'lastSeenAt' => $nowTs,
            ];
            if ($isFlowExtLogin) {
                $user['activeFlowExtDeviceId'] = $currentDeviceId;
                $user['activeExtDeviceId'] = $currentDeviceId;
            } else {
                $user['activeWebDeviceId'] = $currentDeviceId;
            }
            $user['activeDeviceId'] = $currentDeviceId;
        }

        $user['activeDeviceSessions'] = array_values($sessions);
        $user['singleDeviceEnforced'] = true;
        $user['sessionLoggedOut'] = false;
        $user['lastLoginAt'] = Db::isoNow();
        $user['lastLoginTs'] = time();
        $user['lastLoginIp'] = $currentIp;

        if ($useMysqlFast) {
            Db::upsertSingleUser($user);
        } else {
            $users[$index] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }
        Helpers::recordActiveClientSession($user);
        Helpers::recordLiveActivity($user, [
            'endpoint' => '/auth/login',
            'isCookieFetch' => false,
            'deviceId' => $currentDeviceId,
        ]);

        $safeUser = Helpers::formatSafeUser($user);
        $supportWa = Helpers::resolveUserSupportWhatsapp($user, $settings);
        $safeUser['supportWhatsapp'] = $supportWa;
        $accessPolicy = Helpers::resolveEffectiveAccessPolicyForClient(array_merge(
            Db::defaultSettings()['accessPolicy'],
            is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []
        ));
        $flowSlotsForUser = Db::readSlotsMetaByMode('google_flow');
        if (!Helpers::clientSupportsDynamicSlots()) {
            $flowSlotsForUser = array_values(array_filter($flowSlotsForUser, static fn($s): bool => (int)($s['slotNumber'] ?? 0) <= 10));
        }
        $assignedServer = Helpers::computeUserAssignedSlot($user, $flowSlotsForUser, $settings);

        $token = Db::generateToken([
            'userId' => $user['id'],
            'email' => $user['email'],
            'plan' => $safeUser['plan'],
            'sessionVersion' => $user['sessionVersion'],
            'deviceId' => $currentDeviceId,
            'sid' => $sid,
        ]);

        Http::json([
            'success' => true,
            'token' => $token,
            'user' => $safeUser,
            'supportWhatsapp' => $supportWa,
            'accessPolicy' => $accessPolicy,
            'assignedServer' => $assignedServer,
            'daysLeft' => $safeUser['daysLeft'],
            'deviceSwitchCount' => $user['deviceSwitchCount'],
            'deviceSwitchesRemaining' => 999999,
        ]);
    }

    private static function userMe(string $path): void
    {
        $user = Helpers::requireUser($path);
        Helpers::recordActiveClientSession($user);

        $origin = Http::header('origin');
        $isExtMeRequest = ($path === '/user/me') || str_starts_with($origin, 'chrome-extension://');
        if ($isExtMeRequest && Helpers::isPlanBasicOrLocked($user['plan'] ?? 'basic')) {
            Http::json([
                'success' => false,
                'authenticated' => false,
                'locked' => true,
                'flowLocked' => true,
                'error' => 'Basic Plan par extension nahi chalegi. Please upgrade your plan.',
                'message' => 'Basic Plan par extension nahi chalegi. Please upgrade your plan.',
            ], 403);
        }

        $settings = Db::readSettings();
        $safeUser = Helpers::formatSafeUser($user);
        $supportWa = Helpers::resolveUserSupportWhatsapp($user, $settings);
        $safeUser['supportWhatsapp'] = $supportWa;
        $accessPolicy = Helpers::resolveEffectiveAccessPolicyForClient(array_merge(
            Db::defaultSettings()['accessPolicy'],
            is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []
        ));
        $flowSlotsForUser = Db::readSlotsMetaByMode('google_flow');
        if (!Helpers::clientSupportsDynamicSlots()) {
            $flowSlotsForUser = array_values(array_filter($flowSlotsForUser, static fn($s): bool => (int)($s['slotNumber'] ?? 0) <= 10));
        }
        $assignedServer = Helpers::computeUserAssignedSlot($user, $flowSlotsForUser, $settings);

        $inTok = Helpers::getBearerToken();
        $inPayload = $inTok ? (Db::verifyToken($inTok) ?: []) : [];
        $tokClaims = [
            'userId' => $user['id'],
            'email' => $user['email'],
            'plan' => $safeUser['plan'],
            'sessionVersion' => (int)($user['sessionVersion'] ?? 1),
        ];
        if (!empty($inPayload['sid'])) {
            $tokClaims['sid'] = (string)$inPayload['sid'];
        }
        if (!empty($inPayload['deviceId'])) {
            $tokClaims['deviceId'] = (string)$inPayload['deviceId'];
        }
        $refreshedToken = Db::generateToken($tokClaims);

        $responsePayload = array_merge([
            'success' => true,
            'authenticated' => true,
            'token' => $refreshedToken,
            'user' => $safeUser,
            'supportWhatsapp' => $supportWa,
            'accessPolicy' => $accessPolicy,
            'assignedServer' => $assignedServer,
        ], $safeUser);

        // Write 45s per-user/client disk fast-cache for index.php (eliminates ~15 req/sec MySQL+PHP on /api/auth/me)
        // Skip caching if user plan expires within 120s so expiring accounts lock to the exact second.
        $meUid = (int)($user['id'] ?? 0);
        $expTs = !empty($user['planExpiresAt']) ? @strtotime((string)$user['planExpiresAt']) : false;
        $nearExpiry = ($expTs !== false && $expTs > 0 && ($expTs - time()) <= 120);
        if ($meUid > 0 && !$nearExpiry) {
            $meSv = max(1, (int)($user['sessionVersion'] ?? 1));
            $meSid = (string)($inPayload['sid'] ?? '');
            $ua = Http::header('user-agent');
            $plat = strtolower(trim(Http::header('sec-ch-ua-platform')));
            $isMac = Helpers::isRequestFromMacOS();
            $isNative = (stripos($ua, 'PakFlowDesktop/') !== false) || (stripos($ua, 'Pakflow-Android/') !== false);
            $isExtOrig = str_starts_with(Http::header('origin'), 'chrome-extension://');
            $extV = trim((string)(Http::query('ext_v') ?? Http::header('x-pakflow-ext-version') ?? ''));
            $proto = trim(Http::header('x-pakflow-proto'));
            $dyn = Helpers::clientSupportsDynamicSlots() ? '1' : '0';
            $fullApiPath = str_starts_with($path, '/api/') ? $path : ('/api' . $path);
            $varKey = $fullApiPath . '|' . ($isMac ? '1' : '0') . '|' . ($isNative ? '1' : '0') . '|' . ($isExtOrig ? '1' : '0')
                . '|' . $extV . '|' . $proto . '|' . $dyn . '|' . $meSid;
            $varHash = substr(hash('sha256', $varKey), 0, 10);
            $meDir = Db::dataDir() . DIRECTORY_SEPARATOR . 'me_cache';
            if (!is_dir($meDir)) {
                @mkdir($meDir, 0755, true);
            }
            $encodedMe = json_encode($responsePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($encodedMe) && $encodedMe !== '') {
                $targetMe = $meDir . DIRECTORY_SEPARATOR . 'u_' . $meUid . '_v' . $meSv . '_' . $varHash . '.json';
                $tmpMe = $targetMe . '.tmp.' . getmypid();
                if (@file_put_contents($tmpMe, $encodedMe) !== false) {
                    if (!@rename($tmpMe, $targetMe)) {
                        @unlink($tmpMe);
                    }
                }
            }
        }

        Http::json($responsePayload);
    }

    private static function deductCredits(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        $body = Http::body();
        $rawAmount = isset($body['amount']) && is_numeric($body['amount']) ? (int)round((float)$body['amount']) : 0;
        // Exact per-model credit deduction (Veo Lite=5, Omni 1.1=12, Veo Fast=20, Omni 1.2=60, Veo Quality=100; clamped 1..200)
        $amount = ($rawAmount >= 1 && $rawAmount <= 200) ? $rawAmount : 20;

        if (\App\Database::isEnabled()) {
            $user = Db::findUserByTokenMysql((string)($reqUser['id'] ?? ''), Db::sanitizeEmail($reqUser['email'] ?? ''));
            if (!$user) {
                Http::json(['success' => false, 'error' => 'UserNotFound'], 404);
            }
            $current = isset($user['credits']) ? (int)$user['credits'] : 45000;
            $total = (isset($user['creditsTotal']) && (int)$user['creditsTotal'] > 0) ? (int)$user['creditsTotal'] : 45000;
            if ($current <= 0) {
                Http::json([
                    'success' => false, 'error' => 'InsufficientCredits',
                    'message' => 'You have 0 credits remaining.', 'credits' => 0, 'creditsTotal' => $total,
                ], 403);
            }
            $uid = (int)$user['id'];
            $nowIso = Db::isoNow();
            $pdo = \App\Database::pdo();
            $stmt = $pdo->prepare('UPDATE users SET credits = GREATEST(0, credits - ?), credits_total = CASE WHEN credits_total > 0 THEN credits_total ELSE ? END, updated_at = ? WHERE id = ? AND credits > 0');
            $stmt->execute([$amount, $total, $nowIso, $uid]);
            Db::invalidateUserMeCache($uid);
            $fresh = Db::findUserByIdMysql($uid);
            $nextCredits = $fresh ? max(0, (int)($fresh['credits'] ?? 0)) : max(0, $current - $amount);
            $nextTotal = ($fresh && (int)($fresh['creditsTotal'] ?? 0) > 0) ? (int)$fresh['creditsTotal'] : $total;
            $deductedAmt = min($current, $amount);
            Helpers::recordLiveActivity($fresh ?: $user, [
                'endpoint' => '/user/deduct-credits',
                'isCookieFetch' => false,
                'creditsUsedDelta' => $deductedAmt,
            ]);
            Http::json([
                'success' => true, 'deducted' => $deductedAmt,
                'credits' => $nextCredits, 'creditsTotal' => $nextTotal,
            ]);
        }

        $users = Db::readUsers();
        $idx = -1;
        foreach ($users as $i => $u) {
            if (($u['id'] ?? null) === ($reqUser['id'] ?? null) || Db::sanitizeEmail($u['email'] ?? '') === Db::sanitizeEmail($reqUser['email'] ?? '')) {
                $idx = $i;
                break;
            }
        }
        if ($idx === -1) {
            Http::json(['success' => false, 'error' => 'UserNotFound'], 404);
        }

        $current = isset($users[$idx]['credits']) ? (int)$users[$idx]['credits'] : 45000;
        $total = (isset($users[$idx]['creditsTotal']) && (int)$users[$idx]['creditsTotal'] > 0) ? (int)$users[$idx]['creditsTotal'] : 45000;
        if ($current <= 0) {
            Http::json([
                'success' => false,
                'error' => 'InsufficientCredits',
                'message' => 'You have 0 credits remaining.',
                'credits' => 0,
                'creditsTotal' => $total,
            ], 403);
        }

        $nextCredits = max(0, $current - $amount);
        $users[$idx]['credits'] = $nextCredits;
        $users[$idx]['creditsTotal'] = $total;
        $users[$idx]['updatedAt'] = Db::isoNow();
        Db::writeUsers($users);

        $deductedAmt = min($current, $amount);
        Helpers::recordLiveActivity($users[$idx], [
            'endpoint' => '/user/deduct-credits',
            'isCookieFetch' => false,
            'creditsUsedDelta' => $deductedAmt,
        ]);

        Http::json([
            'success' => true,
            'deducted' => $deductedAmt,
            'credits' => $nextCredits,
            'creditsTotal' => $total,
        ]);
    }

    private static function sanitizeSavedProjects($rawList, bool $keepDataThumbnails = true): array
    {
        if (!is_array($rawList)) {
            return [];
        }
        $byId = [];
        foreach ($rawList as $raw) {
            if (!is_array($raw)) continue;
            $rawIdOrig = trim((string)($raw['rawId'] ?? ($raw['id'] ?? '')));
            if ($rawIdOrig === '' && !empty($raw['url']) && preg_match('#/project/([^/?\#]+)#i', (string)$raw['url'], $mUrl)) {
                $rawIdOrig = trim($mUrl[1]);
            }
            $id = strtolower($rawIdOrig);
            if ($id === '' || strlen($id) > 120) continue;
            $slot = trim((string)($raw['slot'] ?? 'slot_1'));
            if (!preg_match('/^slot_\d+$/', $slot)) $slot = 'slot_1';

            $rawUrl = trim((string)($raw['url'] ?? ''));
            $validFlowUrl = ($rawUrl !== '' && strlen($rawUrl) <= 420 && preg_match('#^https://(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)/#i', $rawUrl));
            $canonicalUrl = $validFlowUrl ? $rawUrl : ('https://flow.google.com/project/' . $rawIdOrig);

            $accHash = preg_replace('/[^a-zA-Z0-9_:-]/', '', trim((string)($raw['accountHash'] ?? ''))) ?? '';
            if (strlen($accHash) > 80) {
                $accHash = substr($accHash, 0, 80);
            }

            $thumb = trim((string)($raw['thumbnail'] ?? ''));
            if ($thumb !== '') {
                $thumbLower = strtolower(substr($thumb, 0, 24));
                if (str_starts_with($thumbLower, 'https://')) {
                    if (strlen($thumb) > 1500) $thumb = '';
                } elseif ($keepDataThumbnails && preg_match('#^data:image/(?:jpeg|jpg|webp|png);base64,[A-Za-z0-9+/=\s]+$#i', $thumb)) {
                    if (strlen($thumb) > 68000) $thumb = '';
                } else {
                    $thumb = '';
                }
            }

            $prev = $byId[$id] ?? null;
            $titleIn = mb_substr(trim((string)($raw['title'] ?? '')), 0, 120);
            $customTitle = !empty($raw['customTitle']) || !empty($prev['customTitle']);
            $finalTitle = $titleIn !== '' ? $titleIn : ($prev['title'] ?? 'Flow Project');
            if (!empty($prev['customTitle']) && empty($raw['customTitle']) && !empty($prev['title'])) {
                $finalTitle = $prev['title'];
            }

            $item = [
                'id' => $id,
                'rawId' => $rawIdOrig,
                'title' => $finalTitle,
                'customTitle' => $customTitle,
                'confirmed' => true,
                'slot' => $slot,
                'url' => $canonicalUrl,
                'createdAt' => (int)($raw['createdAt'] ?? ($prev['createdAt'] ?? (time() * 1000))),
                'updatedAt' => max((int)($prev['updatedAt'] ?? 0), (int)($raw['updatedAt'] ?? (time() * 1000))),
            ];
            $finalAccHash = $accHash !== '' ? $accHash : (string)($prev['accountHash'] ?? '');
            if ($finalAccHash !== '') {
                $item['accountHash'] = $finalAccHash;
            }
            $finalThumb = $thumb !== '' ? $thumb : (string)($prev['thumbnail'] ?? '');
            if ($finalThumb !== '') {
                $item['thumbnail'] = $finalThumb;
            }
            $prompt = trim((string)($raw['prompt'] ?? ($prev['prompt'] ?? '')));
            if ($prompt !== '') {
                $item['prompt'] = mb_substr($prompt, 0, 180);
            }
            $byId[$id] = $item;
        }
        $list = array_values($byId);
        usort($list, static fn($a, $b) => ((int)$b['updatedAt']) <=> ((int)$a['updatedAt']));
        return array_slice($list, 0, 100);
    }

    private static function reportClientTamper(string $apiPath): void
    {
        $user = Helpers::requireUser($apiPath);
        $body = Http::body();
        $rawType = strtoupper(trim((string)($body['type'] ?? 'TAMPER_DETECTED')));
        $allowedTypes = [
            'DOM_TAMPER' => 'MODDED_CLIENT',
            'MODDED_CLIENT' => 'MODDED_CLIENT',
            'THIRD_PARTY_SCRIPT' => 'THIRD_PARTY_SCRIPT',
            'FOREIGN_SCRIPT' => 'THIRD_PARTY_SCRIPT',
            'BOT_AUTOMATION' => 'BOT_AUTOMATION',
            'DEV_UNPACKED' => 'DEV_UNPACKED',
            'UNOFFICIAL_EXT' => 'UNOFFICIAL_EXT',
            'TAMPER_DETECTED' => 'TAMPER_DETECTED',
        ];
        $evType = $allowedTypes[$rawType] ?? 'TAMPER_DETECTED';
        $detail = substr(trim((string)($body['detail'] ?? 'Unauthorized client modification or automation detected')), 0, 220);
        $didAutoSusp = Helpers::autoSuspendUserForTamper((int)$user['id'], $evType, $detail);
        Http::json([
            'success' => true,
            'recorded' => true,
            'autoSuspended' => $didAutoSusp,
            'forceLogout' => $didAutoSusp,
        ]);
    }

    private static function writeUserProjectFastCache(int $uid, int $sessionVer, array $projects): void
    {
        if ($uid <= 0) {
            return;
        }
        $dir = Db::dataDir() . DIRECTORY_SEPARATOR . 'proj_cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $json = json_encode(['success' => true, 'projects' => $projects, 'count' => count($projects)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || $json === '') {
            return;
        }
        $target = $dir . DIRECTORY_SEPARATOR . 'u_' . $uid . '_v' . max(1, $sessionVer) . '.json';
        $tmp = $target . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $json) !== false) {
            if (!@rename($tmp, $target)) {
                @unlink($tmp);
            }
        }
    }

    private static function getUserProjects(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        $uid = (int)($reqUser['id'] ?? 0);
        $sv = (int)($reqUser['sessionVersion'] ?? 1);
        if (is_array($reqUser) && $uid > 0) {
            Helpers::recordLiveActivity($reqUser, [
                'endpoint' => '/user/projects',
                'isProjectsHit' => true,
            ]);
        }
        $projects = Db::readUserProjectVault($uid, $reqUser);
        if ($uid > 0) {
            self::writeUserProjectFastCache($uid, $sv, $projects);
        }
        Http::json(['success' => true, 'projects' => $projects, 'count' => count($projects)]);
    }

    private static function saveUserProjects(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        $body = Http::body();
        $incoming = self::sanitizeSavedProjects($body['projects'] ?? [], true);
        $replaceAll = !empty($body['replace']);

        if (\App\Database::isEnabled()) {
            $user = Db::findUserByTokenMysql((string)($reqUser['id'] ?? ''), Db::sanitizeEmail($reqUser['email'] ?? ''));
            if (!$user) {
                Http::json(['success' => false, 'error' => 'UserNotFound'], 404);
            }
            $uid = (int)$user['id'];
            $existing = Db::readUserProjectVault($uid, $user);
            $merged = $replaceAll ? $incoming : self::sanitizeSavedProjects(array_merge($existing, $incoming), true);
            Db::writeUserProjectVault($uid, $merged);
            self::writeUserProjectFastCache($uid, (int)($user['sessionVersion'] ?? 1), $merged);
            $user['savedProjects'] = self::sanitizeSavedProjects($merged, false);
            Db::upsertSingleUser($user);
            Helpers::recordLiveActivity($user, [
                'endpoint' => '/user/projects',
                'isProjectsHit' => true,
            ]);
            Http::json(['success' => true, 'projects' => $merged, 'count' => count($merged)]);
        }

        $users = Db::readUsers();
        foreach ($users as $i => $u) {
            if ((string)($u['id'] ?? '') === (string)($reqUser['id'] ?? '') || Db::sanitizeEmail($u['email'] ?? '') === Db::sanitizeEmail($reqUser['email'] ?? '')) {
                $uid = (int)$u['id'];
                $existing = Db::readUserProjectVault($uid, $u);
                $merged = $replaceAll ? $incoming : self::sanitizeSavedProjects(array_merge($existing, $incoming), true);
                Db::writeUserProjectVault($uid, $merged);
                $users[$i]['savedProjects'] = self::sanitizeSavedProjects($merged, false);
                Db::writeUsers($users);
                Http::json(['success' => true, 'projects' => $merged, 'count' => count($merged)]);
            }
        }
        Http::json(['success' => false, 'error' => 'UserNotFound'], 404);
    }

    private static function register(): void
    {
        $settings = Db::readSettings();
        if (($settings['allowPublicRegistration'] ?? true) === false) {
            Http::json([
                'error' => 'RegistrationDisabled',
                'message' => 'Public registration is currently disabled by administrator. Please contact an admin or authorized reseller.',
            ], 403);
        }

        $body = Http::body();
        $name = $body['name'] ?? '';
        $username = $body['username'] ?? '';
        $email = $body['email'] ?? '';
        $password = $body['password'] ?? '';
        $deviceId = $body['deviceId'] ?? '';
        $fingerprint = $body['fingerprint'] ?? '';

        if (!$email || !$password) {
            Http::json(['error' => 'ValidationError', 'message' => 'Email and password are required'], 400);
        }

        $cleanEmail = Db::sanitizeEmail($email);
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            Http::json(['error' => 'ValidationError', 'message' => 'Please enter a valid email address'], 400);
        }
        $cleanPass = Helpers::normalizePasswordForEmail($password, $cleanEmail);
        $users = Db::readUsers();

        foreach ($users as $u) {
            if (Db::sanitizeEmail($u['email'] ?? '') === $cleanEmail) {
                Http::json(['error' => 'Conflict', 'message' => 'An account with this email already exists'], 409);
            }
        }

        $localPart = explode('@', $cleanEmail)[0] ?? 'user';
        $rawUsername = trim((string)($username ?: $name ?: $localPart));
        $cleanUsername = preg_replace('/[^a-zA-Z0-9_.-]/', '', $rawUsername) ?: (preg_replace('/[^a-zA-Z0-9_]/', '', $localPart) ?: 'user');
        $initialDeviceId = trim((string)($deviceId ?: $fingerprint ?: Http::header('x-device-id') ?: Http::header('user-agent') ?: 'device_unknown'));

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = time();
        Db::savePendingSignup($cleanEmail, [
            'name' => $name ? Db::sanitizeCredential($name) : $rawUsername,
            'username' => $cleanUsername,
            'email' => $cleanEmail,
            'passwordHash' => Db::hashPassword($cleanPass),
            'plainPasswordHint' => $cleanPass,
            'deviceId' => $initialDeviceId,
            'code' => $code,
            'expiresAt' => $now + 900,
        ]);

        $sent = Mailer::sendSignupVerificationCode($cleanEmail, $code);
        if (!$sent) {
            Http::json([
                'success' => false,
                'error' => 'EmailFailed',
                'message' => 'Could not send verification email. Please check your email address or try again later.',
            ], 502);
        }

        Http::json([
            'success' => true,
            'requiresVerification' => true,
            'email' => $cleanEmail,
            'message' => "Verification code sent to $cleanEmail. Please enter the 6-digit code to create your account.",
        ]);
    }

    private static function pendingSignupsFile(): string
    {
        return Db::dataDir() . DIRECTORY_SEPARATOR . 'pending_signups.json';
    }

    private static function verifySignup(): void
    {
        $body = Http::body();
        $cleanEmail = Db::sanitizeEmail($body['email'] ?? '');
        $code = trim((string)($body['code'] ?? ''));

        if ($cleanEmail === '' || $code === '') {
            Http::json(['success' => false, 'message' => 'Email and 6-digit verification code are required'], 400);
        }

        $entry = Db::getPendingSignup($cleanEmail);

        if (!$entry || ($entry['expiresAt'] ?? 0) < time() || !hash_equals((string)($entry['code'] ?? ''), $code)) {
            Http::json(['success' => false, 'message' => 'Invalid or expired verification code'], 400);
        }

        $users = Db::readUsers(true);
        foreach ($users as $u) {
            if (Db::sanitizeEmail($u['email'] ?? '') === $cleanEmail) {
                Db::deletePendingSignup($cleanEmail);
                Http::json(['success' => false, 'message' => 'An account with this email already exists'], 409);
            }
        }

        Db::unmarkUserDeleted($cleanEmail);
        $trialDays = 30;
        $nowIso = Db::isoNow();
        $planExpiresAt = Db::isoNow($trialDays * 86400);

        $newUser = [
            'id' => Db::nextUserId($users),
            'name' => $entry['name'],
            'username' => $entry['username'],
            'email' => $cleanEmail,
            'passwordHash' => $entry['passwordHash'],
            'plainPasswordHint' => $entry['plainPasswordHint'],
            'plan' => 'basic',
            'rawPlan' => 'basic',
            'planLabel' => 'Basic Plan',
            'credits' => 0,
            'creditsTotal' => 0,
            'planExpiresAt' => $planExpiresAt,
            'daysRemaining' => $trialDays,
            'status' => 'active',
            'onboardingAccepted' => true,
            'emailVerified' => true,
            'sessionVersion' => 1,
            'singleDeviceEnforced' => true,
            'deviceSwitchCount' => 0,
            'activeDeviceId' => $entry['deviceId'],
            'activeWebDeviceId' => $entry['deviceId'],
            'createdAt' => $nowIso,
            'updatedAt' => $nowIso,
        ];

        Db::unmarkUserDeleted($cleanEmail);
        $users[] = $newUser;
        Db::writeUsers($users, ['immediate' => true]);
        Helpers::recordActiveClientSession($newUser);

        Db::deletePendingSignup($cleanEmail);

        @Mailer::sendWelcomeEmail($cleanEmail, (string)$newUser['name']);

        $token = Db::generateToken(['userId' => $newUser['id'], 'email' => $newUser['email'], 'plan' => 'basic', 'sessionVersion' => 1]);
        $safeUser = Helpers::formatSafeUser($newUser);

        Http::json([
            'success' => true,
            'message' => 'Email verified and account created successfully!',
            'token' => $token,
            'userId' => $newUser['id'],
            'email' => $newUser['email'],
            'user' => $safeUser,
        ], 201);
    }

    private static function resendSignupCode(): void
    {
        $body = Http::body();
        $cleanEmail = Db::sanitizeEmail($body['email'] ?? '');
        if ($cleanEmail === '') {
            Http::json(['success' => false, 'message' => 'Email is required'], 400);
        }

        $entry = Db::getPendingSignup($cleanEmail);
        if (!$entry) {
            Http::json(['success' => false, 'message' => 'No pending signup found for this email. Please fill the signup form again.'], 404);
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $entry['code'] = $code;
        $entry['expiresAt'] = time() + 900;
        Db::savePendingSignup($cleanEmail, $entry);

        $sent = Mailer::sendSignupVerificationCode($cleanEmail, $code);
        if (!$sent) {
            Http::json(['success' => false, 'message' => 'Could not resend verification email.'], 502);
        }

        Http::json(['success' => true, 'message' => "New 6-digit verification code sent to $cleanEmail"]);
    }

    private static function subscriptionState(): void
    {
        $token = Helpers::getBearerToken();
        if ($token) {
            $payload = Db::verifyToken($token);
            if ($payload) {
                $u = \App\Database::isEnabled()
                    ? Db::findUserByTokenMysql(
                        isset($payload['userId']) ? (string)$payload['userId'] : null,
                        Db::sanitizeEmail($payload['email'] ?? '')
                    )
                    : Helpers::findUserByTokenPayload(Db::readUsers(), $payload);
                if ($u) {
                    $currentPlan = Helpers::normalizeClientPlan($u['plan'] ?? 'basic', (string)($u['email'] ?? ''));
                    $isHeavyUser = ($currentPlan === 'heavy');
                    $days = Db::calculateDaysRemaining($u['planExpiresAt'] ?? null);
                    $planExpiresAt = $u['planExpiresAt'] ?? Db::isoNow(max(1, $days ?: 30) * 86400);
                    $expTs = !empty($u['planExpiresAt']) ? strtotime((string)$u['planExpiresAt']) : false;
                    $isExpired = ($expTs !== false && $expTs <= time());
                    Http::json([
                        'planActive' => !$isExpired && ($u['status'] ?? 'active') !== 'suspended',
                        'status' => $isExpired ? 'expired' : ($u['status'] ?? 'active'),
                        'currentPlan' => $currentPlan,
                        'rawPlan' => $isHeavyUser ? 'heavy' : ($u['plan'] ?? 'basic'),
                        'planLabel' => Helpers::formatClientPlanLabel($currentPlan),
                        'isHeavy' => $isHeavyUser,
                        'heavyCredits' => $isHeavyUser ? ((int)($u['heavyCredits'] ?? 6200) ?: 6200) : 0,
                        'ttsCredits' => (int)($u['ttsCredits'] ?? 45000) ?: 45000,
                        'planExpiresAt' => $planExpiresAt,
                        'daysRemaining' => $days,
                        'pendingOrder' => null,
                    ]);
                }
            }
        }
        Http::json(['planActive' => false, 'status' => 'inactive', 'currentPlan' => null, 'planExpiresAt' => null, 'pendingOrder' => null]);
    }

    private static function userChangePassword(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        $body = Http::body();
        $currentPassword = (string)($body['currentPassword'] ?? '');
        $newPassword = (string)($body['newPassword'] ?? '');
        if (strlen(trim($newPassword)) < 4) {
            Http::json(['success' => false, 'message' => 'New password must be at least 4 characters'], 400);
        }

        if (\App\Database::isEnabled()) {
            $user = Db::findUserByTokenMysql((string)($reqUser['id'] ?? ''), Db::sanitizeEmail($reqUser['email'] ?? ''));
            if (!$user) {
                Http::json(['success' => false, 'message' => 'User not found'], 404);
            }
            if ($currentPassword !== '' && !Db::verifyPassword($currentPassword, $user['passwordHash'] ?? '', (string)($user['plainPasswordHint'] ?? ''), (string)($user['email'] ?? ''))) {
                Http::json(['success' => false, 'message' => 'Current password is incorrect'], 400);
            }
            $cleanPass = Helpers::normalizePasswordForEmail($newPassword, (string)($user['email'] ?? ''));
            $user['passwordHash'] = Db::hashPassword($cleanPass);
            $user['plainPasswordHint'] = $cleanPass;
            $user['updatedAt'] = Db::isoNow();
            Db::upsertSingleUser($user);
            Http::json(['success' => true, 'message' => 'Password updated successfully']);
        }

        $users = Db::readUsers(true);
        $idx = -1;
        foreach ($users as $i => $u) {
            if (($u['id'] ?? null) === ($reqUser['id'] ?? null) || Db::sanitizeEmail($u['email'] ?? '') === Db::sanitizeEmail($reqUser['email'] ?? '')) {
                $idx = $i;
                break;
            }
        }
        if ($idx === -1) {
            Http::json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user = $users[$idx];
        if ($currentPassword !== '' && !Db::verifyPassword($currentPassword, $user['passwordHash'] ?? '', (string)($user['plainPasswordHint'] ?? ''), (string)($user['email'] ?? ''))) {
            Http::json(['success' => false, 'message' => 'Current password is incorrect'], 400);
        }

        $cleanPass = Helpers::normalizePasswordForEmail($newPassword, (string)($user['email'] ?? ''));
        $users[$idx]['passwordHash'] = Db::hashPassword($cleanPass);
        $users[$idx]['plainPasswordHint'] = $cleanPass;
        $users[$idx]['updatedAt'] = Db::isoNow();
        Db::writeUsers($users, ['immediate' => true]);

        Http::json(['success' => true, 'message' => 'Password updated successfully']);
    }

    private static function userChangeEmail(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        $body = Http::body();
        $newEmail = Db::sanitizeEmail($body['newEmail'] ?? ($body['email'] ?? ''));
        if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            Http::json(['success' => false, 'message' => 'Please enter a valid email address'], 400);
        }

        if (\App\Database::isEnabled()) {
            $user = Db::findUserByIdMysql((int)($reqUser['id'] ?? 0));
            if (!$user) {
                Http::json(['success' => false, 'message' => 'User not found'], 404);
            }
            $conflict = Db::findUserByTokenMysql(null, $newEmail);
            if ($conflict && (int)($conflict['id'] ?? 0) !== (int)$user['id']) {
                Http::json(['success' => false, 'message' => 'This email is already in use by another account'], 409);
            }
            Db::unmarkUserDeleted($newEmail, $user['id']);
            $user['email'] = $newEmail;
            $user['updatedAt'] = Db::isoNow();
            Db::upsertSingleUser($user);
            $safeUser = Helpers::formatSafeUser($user);
            $newToken = Db::generateToken([
                'userId' => $user['id'],
                'email' => $newEmail,
                'plan' => $safeUser['plan'],
                'sessionVersion' => (int)($user['sessionVersion'] ?? 1),
            ]);
            Http::json([
                'success' => true,
                'message' => 'Email updated successfully',
                'token' => $newToken,
                'user' => $safeUser,
            ]);
        }

        $users = Db::readUsers(true);
        $idx = -1;
        foreach ($users as $i => $u) {
            if (($u['id'] ?? null) === ($reqUser['id'] ?? null)) {
                $idx = $i;
                continue;
            }
            if (Db::sanitizeEmail($u['email'] ?? '') === $newEmail) {
                Http::json(['success' => false, 'message' => 'This email is already in use by another account'], 409);
            }
        }
        if ($idx === -1) {
            Http::json(['success' => false, 'message' => 'User not found'], 404);
        }

        Db::unmarkUserDeleted($newEmail, $users[$idx]['id'] ?? null);
        $users[$idx]['email'] = $newEmail;
        $users[$idx]['updatedAt'] = Db::isoNow();
        Db::writeUsers($users, ['immediate' => true]);

        $safeUser = Helpers::formatSafeUser($users[$idx]);
        $newToken = Db::generateToken([
            'userId' => $users[$idx]['id'],
            'email' => $newEmail,
            'plan' => $safeUser['plan'],
            'sessionVersion' => (int)($users[$idx]['sessionVersion'] ?? 1),
        ]);

        Http::json([
            'success' => true,
            'message' => 'Email updated successfully',
            'token' => $newToken,
            'user' => $safeUser,
        ]);
    }

    private static function userDeleteAccount(string $path): void
    {
        $reqUser = Helpers::requireUser($path);
        if (\App\Database::isEnabled()) {
            $user = Db::findUserByTokenMysql((string)($reqUser['id'] ?? ''), Db::sanitizeEmail($reqUser['email'] ?? ''));
            if (!$user) {
                Http::json(['success' => false, 'message' => 'User not found'], 404);
            }
            Db::markUserDeleted($user['id'] ?? null, (string)($user['email'] ?? ''));
            Helpers::purgeActiveClientSessionsForUser($user['id'] ?? null, (string)($user['email'] ?? ''));
            Db::deleteSingleUserMysql((int)$user['id']);
            Helpers::clearActiveClientSession();
            Http::json(['success' => true, 'message' => 'Your account has been deleted']);
        }
        $users = Db::readUsers(true);
        $found = false;
        $filtered = [];
        foreach ($users as $u) {
            if (($u['id'] ?? null) === ($reqUser['id'] ?? null) && Db::sanitizeEmail($u['email'] ?? '') === Db::sanitizeEmail($reqUser['email'] ?? '')) {
                $found = true;
                Db::markUserDeleted($u['id'] ?? null, (string)($u['email'] ?? ''));
                Helpers::purgeActiveClientSessionsForUser($u['id'] ?? null, (string)($u['email'] ?? ''));
                continue;
            }
            $filtered[] = $u;
        }
        if (!$found) {
            Http::json(['success' => false, 'message' => 'User not found'], 404);
        }
        Db::writeUsers($filtered, ['immediate' => true]);
        Helpers::clearActiveClientSession();
        Http::json(['success' => true, 'message' => 'Your account has been deleted']);
    }

    private static function resetsFile(): string
    {
        return Db::dataDir() . DIRECTORY_SEPARATOR . 'password_resets.json';
    }

    private static function forgotPassword(): void
    {
        $body = Http::body();
        $email = Db::sanitizeEmail($body['email'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Http::json(['success' => false, 'message' => 'Please enter a valid email address'], 400);
        }

        if (\App\Database::isEnabled()) {
            $matchedUser = Db::findUserByLoginIdentifierMysql($email);
            if (!$matchedUser) {
                Http::json(['success' => false, 'message' => 'No account found with this email address'], 404);
            }
            $targetEmail = Db::sanitizeEmail($matchedUser['email'] ?? $email);
        } else {
            $users = Db::readUsers(true);
            $index = Helpers::findUserIndexByLoginIdentifier($users, $email);
            if ($index === -1) {
                Http::json(['success' => false, 'message' => 'No account found with this email address'], 404);
            }
            $targetEmail = Db::sanitizeEmail($users[$index]['email'] ?? $email);
        }
        $token = bin2hex(random_bytes(24));

        Db::savePasswordReset($token, $targetEmail, time() + 1800);

        $host = $_SERVER['HTTP_HOST'] ?? 'flowbypak.com';
        $isLocal = str_starts_with($host, '127.0.0.1') || str_starts_with($host, 'localhost');
        $baseUrl = $isLocal ? ('http://' . $host) : 'https://flowbypak.com';
        $resetUrl = $baseUrl . '/reset-password?token=' . $token;

        $sent = Mailer::sendPasswordResetLink($targetEmail, $resetUrl);
        if (!$sent) {
            Http::json(['success' => false, 'message' => 'Could not send reset email. Please check SMTP connectivity or try again later.'], 502);
        }

        Http::json(['success' => true, 'message' => "A password reset link has been sent to $targetEmail"]);
    }

    private static function resetPassword(): void
    {
        $body = Http::body();
        $token = trim((string)($body['token'] ?? ''));
        $newPassword = (string)($body['newPassword'] ?? '');

        if ($token === '' || strlen(trim($newPassword)) < 4) {
            Http::json(['success' => false, 'message' => 'Valid reset token and new password (min 4 chars) are required'], 400);
        }

        $entry = Db::getPasswordReset($token);
        if (!$entry || ($entry['expiresAt'] ?? 0) < time() || empty($entry['email'])) {
            Http::json(['success' => false, 'message' => 'Invalid or expired reset link. Please request a new one.'], 400);
        }

        $email = Db::sanitizeEmail($entry['email']);
        if (\App\Database::isEnabled()) {
            $user = Db::findUserByLoginIdentifierMysql($email);
            if (!$user) {
                Http::json(['success' => false, 'message' => 'Account not found'], 404);
            }
            $cleanPass = Helpers::normalizePasswordForEmail($newPassword, (string)($user['email'] ?? ''));
            $user['passwordHash'] = Db::hashPassword($cleanPass);
            $user['plainPasswordHint'] = $cleanPass;
            $user['sessionVersion'] = (int)($user['sessionVersion'] ?? 1) + 1;
            $user['updatedAt'] = Db::isoNow();
            Db::upsertSingleUser($user);
            Db::deletePasswordReset($token);
            Http::json(['success' => true, 'message' => 'Password reset successfully! You can now sign in.']);
        }
        $users = Db::readUsers(true);
        $index = Helpers::findUserIndexByLoginIdentifier($users, $email);
        if ($index === -1) {
            Http::json(['success' => false, 'message' => 'Account not found'], 404);
        }

        $cleanPass = Helpers::normalizePasswordForEmail($newPassword, (string)($users[$index]['email'] ?? ''));
        $users[$index]['passwordHash'] = Db::hashPassword($cleanPass);
        $users[$index]['plainPasswordHint'] = $cleanPass;
        $users[$index]['sessionVersion'] = (int)($users[$index]['sessionVersion'] ?? 1) + 1;
        $users[$index]['updatedAt'] = Db::isoNow();
        Db::writeUsers($users, ['immediate' => true]);

        Db::deletePasswordReset($token);

        Http::json(['success' => true, 'message' => 'Password reset successfully! You can now sign in.']);
    }

    private static function activateSelfDemo(): void
    {
        $token = Helpers::getBearerToken();
        if (!$token) {
            Http::json(['success' => false, 'error' => 'Unauthorized', 'message' => 'Please sign in or register first to activate your Free Demo.'], 401);
        }
        $payload = Db::verifyToken($token);
        if (!$payload || empty($payload['userId'])) {
            Http::json(['success' => false, 'error' => 'Unauthorized', 'message' => 'Session expired. Please sign in again.'], 401);
        }

        $settings = Db::readSettings();
        $demoCfg = Helpers::getDemoConfig($settings);
        if (empty($demoCfg['enabled'])) {
            Http::json([
                'success' => false,
                'error' => 'DemoDisabled',
                'message' => 'Free Demo is currently turned OFF by administrator. Please contact a reseller for Pro or Max plans.',
            ], 403);
        }

        $body = Http::body();
        $rawDeviceId = trim((string)($body['deviceId'] ?? Http::header('x-pakflow-device-id')));
        $deviceId = preg_replace('/[^a-zA-Z0-9._:-]/', '', $rawDeviceId) ?? '';
        if (strlen($deviceId) < 8) {
            Http::json([
                'success' => false,
                'error' => 'DeviceIdRequired',
                'message' => 'Device verification failed. Please refresh the page and try again.',
            ], 400);
        }
        $deviceId = substr($deviceId, 0, 120);
        $rawFp = trim((string)($body['deviceFingerprint'] ?? Http::header('x-pakflow-device-fp')));
        $deviceFp = substr(preg_replace('/[^a-zA-Z0-9._:-]/', '', $rawFp) ?? '', 0, 120);
        $clientIp = Helpers::getClientIp();

        $useMysql = \App\Database::isEnabled();
        $users = null;
        $idx = -1;
        if ($useMysql) {
            $user = Db::findUserByTokenMysql((string)$payload['userId'], Db::sanitizeEmail($payload['email'] ?? ''));
            if (!$user) {
                Http::json(['success' => false, 'error' => 'NotFound', 'message' => 'Account not found.'], 404);
            }
        } else {
            $users = Db::readUsers(true);
            foreach ($users as $i => $u) {
                if ((string)($u['id'] ?? '') === (string)$payload['userId']) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === -1) {
                Http::json(['success' => false, 'error' => 'NotFound', 'message' => 'Account not found.'], 404);
            }
            $user = $users[$idx];
        }

        if (($user['status'] ?? '') === 'suspended' || !empty($user['isLocked'])) {
            Http::json(Helpers::buildAdminSuspendedPayload(), 403);
        }

        $curPlan = strtolower(trim((string)($user['plan'] ?? 'basic')));
        $isPaidActive = !in_array($curPlan, ['basic', 'free', 'trial', 'starter', 'vibe', 'demo'], true)
            && !Helpers::isUserPlanExpired($user);
        if ($isPaidActive) {
            Http::json([
                'success' => false,
                'error' => 'AlreadySubscribed',
                'message' => 'You already have an active paid plan (' . strtoupper($curPlan) . ').',
            ], 409);
        }
        if ($curPlan === 'demo' || !empty($user['demoClaimedAt']) || !empty($user['isDemo'])) {
            Http::json([
                'success' => false,
                'error' => 'DemoAlreadyUsed',
                'message' => 'This account has already claimed a Free Demo. Please contact a reseller to upgrade to Pro or Max.',
            ], 409);
        }

        // Strict anti-abuse check: 1 IP = 1 Demo AND 1 Device ID = 1 Demo
        $claims = Db::readDemoClaims();
        foreach ($claims as $c) {
            if (!is_array($c)) {
                continue;
            }
            $cIp = trim((string)($c['ip'] ?? ''));
            $cDev = trim((string)($c['deviceId'] ?? ''));
            $cFp = trim((string)($c['deviceFingerprint'] ?? ''));
            if (!empty($demoCfg['onePerIp']) && $clientIp !== '' && $cIp !== '' && $cIp === $clientIp) {
                Http::json([
                    'success' => false,
                    'error' => 'DemoIpLimit',
                    'message' => 'A Free Demo has already been claimed from your IP address. Only 1 Free Demo is allowed per IP.',
                ], 409);
            }
            if (!empty($demoCfg['onePerDevice']) && (($cDev !== '' && $cDev === $deviceId) || ($deviceFp !== '' && $cFp !== '' && $cFp === $deviceFp))) {
                Http::json([
                    'success' => false,
                    'error' => 'DemoDeviceLimit',
                    'message' => 'A Free Demo has already been claimed on this device. Only 1 Free Demo is allowed per device.',
                ], 409);
            }
        }

        $durationSec = max(60, (int)$demoCfg['durationSeconds']);
        $credits = max(50, (int)$demoCfg['credits']);
        $demoHours = $demoCfg['durationUnit'] === 'days'
            ? ((float)$demoCfg['durationValue'] * 24.0)
            : (float)$demoCfg['durationValue'];

        $user['plan'] = 'demo';
        $user['isDemo'] = true;
        $user['demoSource'] = 'site';
        $user['status'] = 'active';
        $user['demoHours'] = $demoHours;
        $user['demoDurationValue'] = $demoCfg['durationValue'];
        $user['demoDurationUnit'] = $demoCfg['durationUnit'];
        $user['credits'] = $credits;
        $user['creditsTotal'] = $credits;
        $user['maxDevices'] = 1;
        $user['planExpiresAt'] = Db::isoNow($durationSec);
        $user['daysRemaining'] = max(1, (int)ceil($durationSec / 86400));
        $user['requestedDays'] = $demoCfg['durationUnit'] === 'days' ? (int)$demoCfg['durationValue'] : 1;
        $user['demoClaimedAt'] = Db::isoNow();
        $user['demoClaimIp'] = $clientIp;
        $user['demoClaimDeviceId'] = $deviceId;
        $user['updatedAt'] = Db::isoNow();

        Db::unmarkUserDeleted((string)($user['email'] ?? ''), $user['id'] ?? null);
        if ($useMysql) {
            Db::upsertSingleUser($user);
        } else {
            $users[$idx] = $user;
            Db::writeUsers($users, ['immediate' => true]);
        }

        Db::recordDemoClaim($clientIp, $deviceId, (int)($user['id'] ?? 0), (string)($user['email'] ?? ''), $deviceFp);
        Helpers::recordActiveClientSession($user);

        $safe = $user;
        unset($safe['passwordHash']);
        Http::json([
            'success' => true,
            'message' => "Free Demo activated for {$demoCfg['durationLabel']} ({$credits} AI Credits)!",
            'user' => $safe,
            'demoConfig' => $demoCfg,
        ]);
    }
}
