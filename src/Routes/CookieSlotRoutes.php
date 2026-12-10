<?php
declare(strict_types=1);

namespace App\Routes;

use App\Db;
use App\Helpers;
use App\Http;
use App\PakTts;

final class CookieSlotRoutes
{
    private const TOOL_KEY_MAP = [
        'chatgpt' => 'chatgpt',
        'grok' => 'supergrok',
        'supergrok' => 'supergrok',
        'meta' => 'meta_ai',
        'meta-ai' => 'meta_ai',
        'meta_ai' => 'meta_ai',
        'muse' => 'muse_ai',
        'muse-ai' => 'muse_ai',
        'muse_ai' => 'muse_ai',
    ];

    public static function dispatch(string $method, string $path): bool
    {
        if ($method === 'GET' && $path === '/admin/tool-cookies') {
            Helpers::requireAdmin();
            Http::json(['success' => true, 'disabled' => true, 'toolCookies' => (object)[]]);
        }
        if ($method === 'POST' && preg_match('#^/admin/tool-cookies/([^/]+)$#', $path, $m)) {
            $admin = Helpers::requireAdmin();
            self::saveToolCookies($m[1], $admin);
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/admin/tool-cookies/([^/]+)$#', $path, $m)) {
            Helpers::requireAdmin();
            $rawKey = strtolower(trim($m[1]));
            $toolKey = self::TOOL_KEY_MAP[$rawKey] ?? $rawKey;
            $toolCookies = Db::readToolCookies();
            if (isset($toolCookies[$toolKey])) {
                $toolCookies[$toolKey]['cookies'] = [];
                $toolCookies[$toolKey]['cookieCount'] = 0;
                $toolCookies[$toolKey]['status'] = 'EMPTY';
                $toolCookies[$toolKey]['updatedAt'] = null;
                Db::writeToolCookies($toolCookies);
            }
            Http::json(['success' => true, 'message' => "Cleared cookies for $toolKey", 'toolCookies' => $toolCookies]);
        }

        if ($method === 'GET' && $path === '/admin/slots') {
            Helpers::requireAdmin();
            Http::json(['success' => true, 'slots' => Db::readSlots(), 'maxSlots' => Db::MAX_SLOT_NUMBER]);
        }
        if ($method === 'POST' && $path === '/admin/slots/create') {
            Helpers::requireAdmin();
            self::createSlots();
            return true;
        }
        if ($method === 'POST' && $path === '/admin/slots/bulk') {
            Helpers::requireAdmin();
            self::bulkSlots();
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/slots/(\d+)/status$#', $path, $m)) {
            Helpers::requireAdmin();
            self::toggleSlotStatus((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/slots/(\d+)/activate$#', $path, $m)) {
            Helpers::requireAdmin();
            self::activateSlot((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/slots/(\d+)/rename$#', $path, $m)) {
            Helpers::requireAdmin();
            self::renameSlot((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/slots/(\d+)/remove$#', $path, $m)) {
            Helpers::requireAdmin();
            self::removeExtraSlot((int)$m[1]);
            return true;
        }
        if ($method === 'POST' && preg_match('#^/admin/slots/([^/]+)$#', $path, $m)) {
            $admin = Helpers::requireAdmin();
            self::saveSlot($m[1], $admin);
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/admin/slots/(\d+)$#', $path, $m)) {
            Helpers::requireAdmin();
            if (in_array(strtolower((string)Http::query('remove', '')), ['1', 'true', 'yes'], true)) {
                self::removeExtraSlot((int)$m[1]);
                return true;
            }
            self::clearSlot((int)$m[1]);
            return true;
        }

        if ($method === 'GET' && in_array($path, ['/cookies', '/slots', '/api/slots'], true)) {
            self::publicSlotsList();
            return true;
        }
        if ($method === 'GET' && $path === '/cookies/active') {
            self::publicActiveCookie();
            return true;
        }
        if ($method === 'GET' && in_array($path, ['/cookies/all-tools', '/cookies/tools'], true)) {
            self::publicAllTools();
            return true;
        }
        if ($method === 'GET' && preg_match('#^/cookies/tool/([^/]+)$#', $path, $m)) {
            self::publicToolCookie($m[1]);
            return true;
        }
        if ($method === 'GET' && preg_match('#^/cookies/([^/]+)$#', $path, $m)) {
            self::publicCookieById($m[1]);
            return true;
        }

        if ($method === 'GET' && $path === '/prompts') {
            Http::json(['success' => true, 'disabled' => true, 'prompts' => [], 'total' => 0]);
        }
        if ($method === 'GET' && $path === '/admin/prompts') {
            Helpers::requireAdmin();
            Http::json(['success' => true, 'disabled' => true, 'prompts' => []]);
        }
        if ($method === 'POST' && $path === '/admin/prompts') {
            Helpers::requireAdmin();
            self::adminCreatePrompt();
            return true;
        }
        if ($method === 'DELETE' && preg_match('#^/admin/prompts/([^/]+)$#', $path, $m)) {
            Helpers::requireAdmin();
            self::adminDeletePrompt($m[1]);
            return true;
        }

        if (in_array($path, ['/assistant/chat', '/assistant'], true)) {
            Http::json(['reply' => 'Contact us on flowbypak.site@gmail.com']);
        }
        if ($method === 'POST' && $path === '/pak-tts/synthesize') {
            Http::json(['success' => false, 'disabled' => true, 'error' => 'ToolDisabled', 'message' => 'Voice studio has been removed. Only Google Flow is active.'], 410);
        }

        return false;
    }

    private static function applyOptInCookieEncryption(array $payload, array $cookies): array
    {
        if (empty($cookies)) {
            return $payload;
        }
        $extVer = Helpers::getPakFlowExtVersionString();
        if (!Helpers::shouldEncryptCookiePayload($extVer)) {
            return $payload;
        }
        $tok = Helpers::getBearerToken() ?? '';
        $enc = Helpers::encryptCookiePayload($cookies, $extVer, $tok);
        if (!is_array($enc)) {
            return $payload;
        }
        $payload['cookies'] = [];
        $payload['data'] = [];
        $payload['encVersion'] = $enc['encVersion'];
        $payload['encNonce'] = $enc['encNonce'];
        $payload['encIv'] = $enc['encIv'];
        $payload['encPayload'] = $enc['encPayload'];
        return $payload;
    }

    private static function saveToolCookies(string $rawToolKey, array $admin): void
    {
        $rawKey = strtolower(trim($rawToolKey));
        $toolKey = self::TOOL_KEY_MAP[$rawKey] ?? $rawKey;
        $toolCookies = Db::readToolCookies();
        $existing = $toolCookies[$toolKey] ?? [
            'id' => $toolKey,
            'name' => strtoupper($toolKey),
            'cookieCount' => 0,
            'status' => 'EMPTY',
            'cookies' => [],
        ];

        $body = Http::body();
        $inputData = $body['cookies'] ?? ($body['data'] ?? $body);
        $parsedCookies = Db::parseCookiesInput($inputData);
        if (empty($parsedCookies)) {
            Http::json(['success' => false, 'error' => 'No valid cookies detected. Please paste JSON cookie array or Netscape format.'], 400);
        }

        $toolCookies[$toolKey] = array_merge($existing, [
            'id' => $toolKey,
            'cookies' => $parsedCookies,
            'cookieCount' => count($parsedCookies),
            'status' => 'ACTIVE',
            'updatedAt' => date('m/d/Y, H:i:s'),
            'updatedBy' => $admin['email'] ?? 'Super Admin',
        ]);
        Db::writeToolCookies($toolCookies);

        $count = count($parsedCookies);
        Http::json([
            'success' => true,
            'count' => $count,
            'message' => "{$toolCookies[$toolKey]['name']} cookies saved successfully ($count cookies).",
            'tool' => $toolCookies[$toolKey],
            'toolCookies' => $toolCookies,
        ]);
    }

    private static function createSlots(): void
    {
        $body = Http::body();
        $rawMode = strtolower(trim((string)($body['mode'] ?? 'google_flow')));
        $mode = in_array($rawMode, ['nano', 'nano_banana', 'nanobanana'], true) ? 'nano_banana' : 'google_flow';
        $count = max(1, min(50, (int)($body['count'] ?? 1)));
        $customName = trim((string)($body['name'] ?? ''));

        $res = Db::createExtraSlots($mode, $count, $customName);
        $createdCount = count($res['created']);
        if ($createdCount === 0) {
            Http::json(['success' => false, 'error' => 'Maximum slot capacity (' . Db::MAX_SLOT_NUMBER . ') reached.'], 400);
        }
        $label = $mode === 'nano_banana' ? 'Nano Banana' : 'Google Flow';
        Http::json([
            'success' => true,
            'createdCount' => $createdCount,
            'created' => $res['created'],
            'slots' => $res['slots'],
            'maxSlots' => Db::MAX_SLOT_NUMBER,
            'message' => "Added {$createdCount} new {$label} slot" . ($createdCount === 1 ? '' : 's') . '!',
        ]);
    }

    private static function removeExtraSlot(int $slotNum): void
    {
        if ($slotNum < 16 || $slotNum > Db::MAX_SLOT_NUMBER) {
            Http::json(['success' => false, 'error' => 'Base slots 1–15 cannot be deleted (use Clear to empty cookies).'], 400);
        }
        $ok = Db::deleteExtraSlot($slotNum);
        if (!$ok) {
            Http::json(['success' => false, 'error' => "Slot $slotNum not found."], 404);
        }
        Http::json([
            'success' => true,
            'removedSlot' => $slotNum,
            'slots' => Db::readSlots(),
            'message' => "Extra Slot $slotNum permanently removed.",
        ]);
    }

    private static function saveSlot(string $rawSlotNum, array $admin): void
    {
        $slotNum = (int)$rawSlotNum;
        if ($slotNum < 1 || $slotNum > Db::MAX_SLOT_NUMBER) {
            Http::json(['success' => false, 'error' => "Invalid slot number $rawSlotNum. Allowed: 1 to " . Db::MAX_SLOT_NUMBER . '.'], 400);
        }

        $body = Http::body();
        $inputData = $body['cookies'] ?? ($body['data'] ?? $body);
        $cookies = Db::parseCookiesInput($inputData);
        if (empty($cookies)) {
            Http::json(['success' => false, 'error' => 'Please paste a valid JSON cookie array or Netscape format.'], 400);
        }

        $existing = Db::readSlotByNumber($slotNum);
        $reqMode = strtolower(trim((string)($body['mode'] ?? '')));
        $defaultType = ($reqMode === 'nano' || $reqMode === 'nano_banana')
            ? 'Nano Banana Pro'
            : Helpers::getSlotTypeTag($slotNum, is_array($existing) ? (string)($existing['serverType'] ?? '') : null);
        $slotName = (!empty($body['name']) && is_string($body['name']) && trim($body['name']) !== '')
            ? trim($body['name'])
            : (!empty($existing['name']) ? (string)$existing['name'] : "Server $slotNum ($defaultType)");

        $slotPayload = [
            'slotNumber' => $slotNum,
            'name' => $slotName,
            'serverType' => $defaultType,
            'mode' => str_contains(strtolower($defaultType), 'nano') ? 'nano_banana' : 'google_flow',
            'status' => 'ACTIVE',
            'cookieCount' => count($cookies),
            'updatedAt' => date('m/d/Y, H:i:s'),
            'updatedBy' => $admin['email'] ?? 'Super Admin',
            'cookies' => $cookies,
        ];

        $res = Db::upsertSingleSlot($slotPayload, false);
        $cnt = count($cookies);
        $unchanged = empty($res['changed']);
        Http::json([
            'success' => true,
            'count' => $cnt,
            'unchanged' => $unchanged,
            'versionTs' => $res['versionTs'] ?? 0,
            'message' => $unchanged
                ? "Account $slotNum cookies already up to date ($cnt cookies)."
                : "Account $slotNum cookies saved successfully ($cnt cookies).",
            'slot' => $res['slot'],
        ]);
    }

    private static function bulkSlots(): void
    {
        $body = Http::body();
        $action = $body['action'] ?? '';
        $slotNumbers = $body['slotNumbers'] ?? null;
        $slots = Db::readSlots();

        if ($action === 'enable_all') {
            $enabledCount = 0;
            foreach ($slots as $i => $s) {
                if (!empty($s['cookies'])) {
                    $slots[$i]['status'] = 'ACTIVE';
                    $enabledCount++;
                }
            }
            Db::writeSlots($slots);
            Http::json([
                'success' => true,
                'message' => "All $enabledCount loaded account slots are now ENABLED & ACTIVE simultaneously!",
                'slots' => $slots,
            ]);
        }
        if ($action === 'disable_all') {
            foreach ($slots as $i => $s) {
                if (($s['status'] ?? '') === 'ACTIVE') {
                    $slots[$i]['status'] = 'STANDBY';
                }
            }
            Db::writeSlots($slots);
            Http::json(['success' => true, 'message' => 'All account slots have been set to STANDBY.', 'slots' => $slots]);
        }
        if (is_array($slotNumbers)) {
            foreach ($slots as $i => $s) {
                if (in_array($s['slotNumber'], $slotNumbers, false) && !empty($s['cookies'])) {
                    $slots[$i]['status'] = 'ACTIVE';
                }
            }
            Db::writeSlots($slots);
            Http::json(['success' => true, 'message' => 'Selected account slots have been updated.', 'slots' => $slots]);
        }
        Http::json(['success' => false, 'error' => 'Invalid bulk action'], 400);
    }

    private static function toggleSlotStatus(int $slotNum): void
    {
        $body = Http::body();
        $slot = Db::readSlotByNumber($slotNum);
        if (!$slot) {
            Http::json(['success' => false, 'error' => "Slot $slotNum not found."], 404);
        }
        $current = $slot['status'] ?? 'EMPTY';
        if ($current === 'EMPTY' || empty($slot['cookies'])) {
            Http::json(['success' => false, 'error' => 'Cannot activate an empty slot. Please upload cookies first.'], 400);
        }
        $newStatus = $body['status'] ?? ($current === 'ACTIVE' ? 'STANDBY' : 'ACTIVE');
        $slot['status'] = $newStatus;
        Db::upsertSingleSlot($slot, true);
        $slots = Db::readSlots();
        $activeCount = count(array_filter($slots, fn($s) => ($s['status'] ?? '') === 'ACTIVE'));
        Http::json([
            'success' => true,
            'message' => "Account $slotNum is now $newStatus. ($activeCount accounts active simultaneously)",
            'slot' => $slot,
            'slots' => $slots,
        ]);
    }

    private static function activateSlot(int $slotNum): void
    {
        $body = Http::body();
        $exclusive = !empty($body['exclusive']);
        $slot = Db::readSlotByNumber($slotNum);
        if (!$slot) {
            Http::json(['success' => false, 'error' => "Slot $slotNum not found."], 404);
        }
        if (empty($slot['cookies'])) {
            Http::json(['success' => false, 'error' => 'Cannot activate an empty slot. Please upload cookies first.'], 400);
        }
        if ($exclusive) {
            $slots = Db::readSlots();
            foreach ($slots as $i => $s) {
                if ((int)($s['slotNumber'] ?? 0) === $slotNum) {
                    $slots[$i]['status'] = 'ACTIVE';
                    $slot = $slots[$i];
                } elseif (($s['status'] ?? '') === 'ACTIVE') {
                    $slots[$i]['status'] = 'STANDBY';
                }
            }
            Db::writeSlots($slots);
        } else {
            $slot['status'] = 'ACTIVE';
            Db::upsertSingleSlot($slot, true);
            $slots = Db::readSlots();
        }
        $activeCount = count(array_filter($slots, fn($s) => ($s['status'] ?? '') === 'ACTIVE'));
        Http::json([
            'success' => true,
            'message' => "Account $slotNum is now ACTIVE! ($activeCount accounts active simultaneously)",
            'slot' => $slot,
            'slots' => $slots,
        ]);
    }

    private static function renameSlot(int $slotNum): void
    {
        $body = Http::body();
        $slot = Db::readSlotByNumber($slotNum);
        if (!$slot) {
            Http::json(['success' => false, 'error' => "Slot $slotNum not found."], 404);
        }
        $name = trim((string)($body['name'] ?? ''));
        if ($name === '') {
            Http::json(['success' => false, 'error' => 'Slot name cannot be empty.'], 400);
        }
        $slot['name'] = $name;
        Db::upsertSingleSlot($slot, true);
        Http::json(['success' => true, 'message' => "Account $slotNum renamed to '$name'.", 'slot' => $slot, 'slots' => Db::readSlots()]);
    }

    private static function clearSlot(int $slotNum): void
    {
        $slot = Db::readSlotByNumber($slotNum);
        if (!$slot) {
            Http::json(['success' => false, 'error' => "Slot $slotNum not found."], 404);
        }
        $slot['cookies'] = [];
        $slot['cookieCount'] = 0;
        $slot['status'] = 'EMPTY';
        $slot['updatedAt'] = null;
        Db::upsertSingleSlot($slot, true);
        Http::json(['success' => true, 'message' => "Account $slotNum cookies cleared.", 'slot' => $slot, 'slots' => Db::readSlots()]);
    }

    private static function pickRoundRobinNanoSlot(array $slotsList): array
    {
        $nanoPool = array_values(array_filter($slotsList, static fn($s): bool => Db::isNanoSlot($s)));
        usort($nanoPool, fn($a, $b) => ((int)$a['slotNumber']) <=> ((int)$b['slotNumber']));
        $activeWithCookies = array_values(array_filter($nanoPool, fn($s) => ($s['status'] ?? '') === 'ACTIVE' && !empty($s['cookies'])));
        $candidates = !empty($activeWithCookies)
            ? $activeWithCookies
            : array_values(array_filter($nanoPool, fn($s) => !empty($s['cookies'])));
        if (empty($candidates)) {
            return ['slot' => null, 'assignedIndex' => 0];
        }
        if (\App\Database::isEnabled()) {
            $counter = (int)Db::getMetaValue('nano_rr_counter', 0);
            $assignedIndex = $counter % count($candidates);
            Db::setMetaValue('nano_rr_counter', ($counter + 1) % 1000000000);
            return ['slot' => $candidates[$assignedIndex], 'assignedIndex' => $assignedIndex];
        }
        $rrFile = Db::dataDir() . DIRECTORY_SEPARATOR . 'nano_rr_counter.txt';
        $counter = is_file($rrFile) ? (int)@file_get_contents($rrFile) : 0;
        $assignedIndex = $counter % count($candidates);
        @file_put_contents($rrFile, (string)(($counter + 1) % 1000000000), LOCK_EX);
        return ['slot' => $candidates[$assignedIndex], 'assignedIndex' => $assignedIndex];
    }

    private static function publicSlotsList(): void
    {
        $includeCookies = in_array(strtolower((string)Http::query('includeCookies', '')), ['1', 'true', 'yes'], true);
        $access = Helpers::resolveSlotRequestAccess($includeCookies, $includeCookies);
        if ($includeCookies && !empty($access['forcedLogout'])) {
            Http::json($access['forcedLogout'], 401);
        }
        if (!empty($access['creditsExhausted'])) {
            Http::json([
                'success' => false, 'flowLocked' => true, 'creditsExhausted' => true,
                'count' => 0, 'files' => [], 'slots' => [], 'tools' => [],
                'message' => 'Your AI credits have reached 0. Contact support or renew your plan to continue using Google Flow.',
            ], 403);
        }
        if (!empty($access['flowLocked'])) {
            Http::json([
                'success' => true, 'flowLocked' => true, 'plan' => 'basic',
                'count' => 0, 'files' => [], 'slots' => [], 'tools' => [],
                'message' => 'Extensions and AI Tools are locked on Basic Plan. Upgrade your plan to unlock.',
            ]);
        }
        $rawMode = strtolower(trim((string)Http::query('mode', '')));
        $isNanoMode = in_array($rawMode, ['nano', 'nano_banana', 'nanobanana'], true);
        $isAllMode = ($rawMode === 'all');

        $settings = Db::readSettings();
        $accessPolicy = Helpers::resolveEffectiveAccessPolicyForClient(array_merge(
            Db::defaultSettings()['accessPolicy'],
            is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []
        ), $access['user'] ?? null, $settings);
        Helpers::stampResellerExtBypassIp($access['user'] ?? null, $settings);
        $needInlineCookies = $includeCookies && empty($accessPolicy['enforceNewExtProto']);

        $scopedSlots = $needInlineCookies
            ? ($isAllMode ? Db::readSlots() : ($isNanoMode ? Db::readSlotsByMode('nano_banana') : Db::readSlotsByMode('google_flow')))
            : ($isAllMode ? Db::readSlotsMeta() : ($isNanoMode ? Db::readSlotsMetaByMode('nano_banana') : Db::readSlotsMetaByMode('google_flow')));

        // Lock Demo / Site Trial users to ONLY their assigned Cookie Slot(s) first (priority over platform routing),
        // otherwise apply platform-specific dedicated slot routing (Mac / Win Ext / Desktop / Mobile) + Per-User Random Equal Cap.
        $forcedTrialSlots = !$isNanoMode ? Helpers::getSiteTrialAssignedSlots($access['user'] ?? null, $settings) : [];
        $forcedTrialSlot = !$isNanoMode ? Helpers::getSiteTrialAssignedSlot($access['user'] ?? null, $settings) : 0;
        if (!empty($forcedTrialSlots)) {
            $scopedSlots = array_values(array_filter($scopedSlots, fn($s) => in_array((int)$s['slotNumber'], $forcedTrialSlots, true)));
        } elseif (!$isNanoMode && !$isAllMode) {
            $scopedSlots = Helpers::scopeFlowSlotsForClient($scopedSlots, $settings, null, $access['user'] ?? null);
        } elseif ($isAllMode) {
            $flowOnlyAll = array_values(array_filter($scopedSlots, static fn($s): bool => !Db::isNanoSlot($s)));
            $nanoOnlyAll = array_values(array_filter($scopedSlots, static fn($s): bool => Db::isNanoSlot($s)));
            $flowScopedAll = Helpers::scopeFlowSlotsForClient($flowOnlyAll, $settings, null, $access['user'] ?? null);
            $scopedSlots = array_merge($flowScopedAll, $nanoOnlyAll);
        }

        $assignedServer = !$isNanoMode
            ? Helpers::computeUserAssignedSlot($access['user'] ?? null, $scopedSlots, $settings)
            : null;
        $singleSlotInlineOnly = !isset($accessPolicy['singleSlotInlineCookies']) || !empty($accessPolicy['singleSlotInlineCookies']);
        $allowedInlineSlotNum = 0;
        if ($includeCookies && $singleSlotInlineOnly) {
            if ($forcedTrialSlot >= 1 && $forcedTrialSlot <= Db::MAX_SLOT_NUMBER) {
                $allowedInlineSlotNum = $forcedTrialSlot;
            } elseif (!empty($assignedServer['defaultSlot'])) {
                $allowedInlineSlotNum = (int)$assignedServer['defaultSlot'];
            } else {
                foreach ($scopedSlots as $cand) {
                    if (($cand['status'] ?? '') === 'ACTIVE' && !empty($cand['cookies'])) {
                        $allowedInlineSlotNum = (int)$cand['slotNumber'];
                        break;
                    }
                }
            }
        }

        $files = [];
        $maxVer = 0;
        $inlinedSlotNum = 0;
        foreach ($scopedSlots as $s) {
            $num = (int)$s['slotNumber'];
            $vts = (int)($s['versionTs'] ?? 0);
            if ($vts > $maxVer) {
                $maxVer = $vts;
            }
            $slotMode = Db::getSlotMode($s);
            $typeTag = Helpers::getSlotTypeTag($num, (string)($s['serverType'] ?? ''));
            $fallbackName = "Server $num ($typeTag)";
            $displayName = (!empty($s['name']) && !str_starts_with((string)$s['name'], 'Account ')) ? $s['name'] : $fallbackName;
            $count = (int)($s['cookieCount'] ?? count($s['cookies'] ?? []));
            $isActive = ($s['status'] ?? '') === 'ACTIVE';
            $item = [
                'id' => "slot_$num",
                'slotNumber' => $num,
                'filename' => "account_$num.json",
                'name' => $displayName,
                'serverType' => $typeTag,
                'mode' => $slotMode,
                'cookieCount' => $count,
                'status' => $s['status'] ?? 'EMPTY',
                'isActive' => $isActive,
                'hasCookies' => $count > 0,
                'accountHash' => !empty($s['accountHash'])
                    ? (string)$s['accountHash']
                    : (($count > 0 && !empty($s['cookies'])) ? self::computeSlotAccountHash($s['cookies']) : ''),
                'updatedAt' => $s['updatedAt'] ?? null,
                'versionTs' => $vts,
            ];
            $canInlineThisSlot = $includeCookies && empty($accessPolicy['enforceNewExtProto']) && $isActive && $count > 0 && !empty($s['cookies'])
                && (!$singleSlotInlineOnly || $allowedInlineSlotNum === $num);
            if ($canInlineThisSlot) {
                $item['cookies'] = $s['cookies'];
                if ($inlinedSlotNum === 0) {
                    $inlinedSlotNum = $num;
                }
            }
            $files[] = $item;
        }

        if ($inlinedSlotNum > 0) {
            self::enforceCookieScrapeGuard($access['user'] ?? null, $inlinedSlotNum, '/slots?includeCookies=1');
        } elseif (!empty($access['user']) && is_array($access['user'])) {
            // Routine /api/slots metadata checks should NOT inflate cookie_fetches_1h for idle/normal users;
            // only record as a normal 60s heartbeat (direct /api/cookies/* and ?includeCookies=1 pulls count 100%).
            Helpers::recordLiveActivity($access['user'], [
                'endpoint' => '/slots',
                'isCookieFetch' => false,
                'slotNumber' => null,
            ]);
        }

        $slotsVer = $maxVer > 0 ? (string)$maxVer : Db::getSlotsVersion();

        Http::json([
            'success' => true,
            'mode' => $isNanoMode ? 'nano_banana' : ($isAllMode ? 'all' : 'google_flow'),
            'slotsVersion' => $slotsVer,
            'assignedServer' => $assignedServer,
            'accessPolicy' => $accessPolicy,
            'count' => count($files),
            'files' => $files,
            'slots' => $files,
            'tools' => [],
        ]);
    }

    /**
     * Exact 32-bit FNV-1a account fingerprint matching Extension/Desktop/Android computeAccountHash().
     * Non-reversible 8-hex-char ID so clients immediately hide dead projects when Admin swaps a slot's Google account.
     */
    private static function computeSlotAccountHash($cookies): string
    {
        if (!is_array($cookies) || empty($cookies)) {
            return '';
        }
        $prio = ['SAPISID', '__Secure-1PAPISID', '__Secure-3PAPISID', 'SID', '__Secure-1PSID', '__Secure-3PSID'];
        $seed = '';
        foreach ($prio as $key) {
            foreach ($cookies as $c) {
                if (is_array($c) && trim((string)($c['name'] ?? '')) === $key && trim((string)($c['value'] ?? '')) !== '') {
                    $seed = $key . ':' . trim((string)$c['value']);
                    break 2;
                }
            }
        }
        if ($seed === '') {
            return '';
        }
        $h = 2166136261;
        $len = strlen($seed);
        for ($i = 0; $i < $len; $i++) {
            $h ^= ord($seed[$i]);
            $h = (($h * 16777619) & 0xFFFFFFFF);
        }
        return 'acc_' . str_pad(dechex($h), 8, '0', STR_PAD_LEFT);
    }

    private static function enforceCookieScrapeGuard(?array $user, int $slotNumber, string $endpoint, int $slotVersionTs = 0): void
    {
        if (!is_array($user) || empty($user['id'])) {
            return;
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
                'flowLocked' => true,
                'userCooldownActive' => true,
                'cooldownRemainingSec' => $remSec,
                'cooldownUntilTs' => $uCdUntil,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'error' => 'UserCooldownActive',
                'message' => "Account cooldown active — Flow access resumes in {$waitTxt}.",
            ], 429);
        }
        $stats = Helpers::recordLiveActivity($user, [
            'endpoint' => $endpoint,
            'isCookieFetch' => true,
            'slotNumber' => $slotNumber > 0 ? $slotNumber : null,
            'slotVersionTs' => $slotVersionTs,
        ]);
        $settings = Db::readSettings();
        $policy = Helpers::resolveEffectiveAccessPolicyForClient(array_merge(
            Db::defaultSettings()['accessPolicy'],
            is_array($settings['accessPolicy'] ?? null) ? $settings['accessPolicy'] : []
        ));
        $extVerNow = Helpers::getPakFlowExtVersionString();
        $platCheckMob = Helpers::detectClientPlatform($extVerNow);
        if ($platCheckMob['clientType'] === 'android') {
            $mobCfg = is_array($settings['mobileApp'] ?? null) ? $settings['mobileApp'] : [];
            $mobLatest = ltrim(trim((string)($mobCfg['version'] ?? '')), 'vV');
            $mobCur = ltrim(trim((string)($platCheckMob['desktopVersion'] ?? '0')), 'vV');
            if (!empty($mobCfg['forceUpdate']) && $mobLatest !== '' && version_compare($mobCur, $mobLatest, '<')) {
                $mobDl = trim((string)($mobCfg['downloadUrl'] ?? '/downloads/mobile-app')) ?: '/downloads/mobile-app';
                Http::json([
                    'success' => false,
                    'flowLocked' => true,
                    'mobileUpdateRequired' => true,
                    'latestAppVersion' => $mobLatest,
                    'downloadUrl' => $mobDl,
                    'cookieCount' => 0,
                    'cookies' => [],
                    'data' => [],
                    'error' => 'MobileAppUpdateRequired',
                    'message' => "PakFlow Android v{$mobLatest} is required. Please update your Mobile App.",
                ], 403);
            }
        }
        $range = Helpers::getAllowedExtVersionRange($settings);
        $minVer = $range['min'];
        $maxVer = $range['max'];
        if ($extVerNow !== '' && $extVerNow !== '0.0' && !Helpers::isExtVersionAllowed($extVerNow, $settings)) {
            $normClient = Helpers::normalizeExtVersionString($extVerNow, '0.0');
            $isAboveMax = version_compare($normClient, $maxVer, '>');
            $verLabel = ($minVer === $maxVer) ? "v{$maxVer}" : "v{$minVer}–v{$maxVer}";
            Http::json([
                'success' => false,
                'outdatedExtension' => true,
                'versionMismatch' => $isAboveMax,
                'forceLogout' => !$isAboveMax,
                'flowLocked' => true,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'minVersion' => $isAboveMax ? '' : $minVer,
                'latestVersion' => $isAboveMax ? '' : $maxVer,
                'requiredVersion' => $maxVer,
                'downloadUrl' => '/downloads/latest',
                'error' => 'Extension Update Required',
                'message' => "Please download and install the official PakFlow Extension ({$verLabel}) from your user panel.",
            ], 403);
        }
        $rawUaNow = Http::header('user-agent');
        $platNowFast = Helpers::detectClientPlatform($extVerNow);
        $isNativeDesktopOrMob = ($platNowFast['clientType'] === 'desktop' && stripos($rawUaNow, 'PakFlowDesktop/') !== false)
            || ($platNowFast['clientType'] === 'android' && stripos($rawUaNow, 'Pakflow-Android/') !== false);

        // Trap 1: Unmistakable Raw API Script / Headless Automation UA (Python, curl, Axios, Playwright, HeadlessChrome)
        if (!$isNativeDesktopOrMob && Helpers::isRawScriptUserAgent($rawUaNow)) {
            $shortUa = substr(trim($rawUaNow), 0, 90);
            $didAutoSusp = Helpers::autoSuspendUserForTamper(
                (int)$user['id'],
                'RAW_API_SCRIPT',
                "Blocked raw script / headless bot cookie pull (UA: {$shortUa})",
                ['slotNumber' => $slotNumber]
            );
            Http::json([
                'success' => false,
                'flowLocked' => true,
                'forceLogout' => true,
                'autoSuspended' => $didAutoSusp,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'error' => 'UnauthorizedScript',
                'message' => 'Automated scripts and third-party cookie pullers are strictly prohibited.',
            ], 403);
        }

        // Trap 2: Forged X-PakFlow-Proto: 3 header without valid HMAC proof (100% modified/spoofed extension)
        if (!$isNativeDesktopOrMob && trim(Http::header('x-pakflow-proto')) === '3' && !Helpers::isValidNewExtProtoRequest($extVerNow)) {
            $didAutoSusp = Helpers::autoSuspendUserForTamper(
                (int)$user['id'],
                'PROTO_FORGERY',
                'Modified/forged PakFlow v3 protocol proof on cookie pull (ext v' . ($extVerNow ?: 'none') . ')',
                ['slotNumber' => $slotNumber]
            );
            Http::json([
                'success' => false,
                'flowLocked' => true,
                'forceLogout' => true,
                'autoSuspended' => $didAutoSusp,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'error' => 'InvalidIntegrityProof',
                'message' => 'Modified or tampered client detected. Only the official unmodified PakFlow app/extension is permitted.',
            ], 403);
        }

        if (!empty($policy['blockBlankExtVersion'])) {
            if ($extVerNow === '' || $extVerNow === '0.0') {
                Http::json([
                    'success' => false,
                    'flowLocked' => true,
                    'cookieCount' => 0,
                    'cookies' => [],
                    'data' => [],
                    'error' => 'ExtensionRequired',
                    'message' => 'Official PakFlow Chrome Extension (v1.7+) is required to sync Flow sessions.',
                ], 403);
            }
        }
        // Official Chrome Extension ID Whitelist Lock (Competitor-level Mod/Unpacked Detector):
        // Even in Observe mode (when allowedExtensionIds is filled), silently logs foreign extension IDs to Thief Radar;
        // When enforceOfficialExtIds is ON, blocks immediately + auto-suspends if autoSuspendModders is ON!
        $allowedRaw = $policy['allowedExtensionIds'] ?? '';
        $allowedIds = is_array($allowedRaw)
            ? $allowedRaw
            : (preg_split('/[\s,;]+/', (string)$allowedRaw, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $allowedSet = [];
        foreach ($allowedIds as $aid) {
            $cleanAid = strtolower(trim((string)$aid));
            if (preg_match('/^[a-p]{32}$/', $cleanAid)) {
                $allowedSet[$cleanAid] = true;
            }
        }
        if (!empty($allowedSet) && !$isNativeDesktopOrMob) {
            $originExtId = Helpers::getChromeExtensionOriginId();
            $isForeignExtId = ($originExtId !== '' && !isset($allowedSet[$originExtId]));
            $isMissingWhenEnforced = (!empty($policy['enforceOfficialExtIds']) && $originExtId === '');
            if ($isForeignExtId || $isMissingWhenEnforced) {
                $reasonTxt = $isForeignExtId
                    ? "Unofficial/modified unpacked Chrome extension (ID: {$originExtId})"
                    : 'Blocked request missing official Chrome Extension Origin ID';
                if (!empty($policy['enforceOfficialExtIds'])) {
                    $didAutoSusp = Helpers::autoSuspendUserForTamper(
                        (int)$user['id'],
                        'UNOFFICIAL_EXT',
                        $reasonTxt,
                        ['slotNumber' => $slotNumber]
                    );
                    Http::json([
                        'success' => false,
                        'flowLocked' => true,
                        'forceLogout' => true,
                        'unofficialExtension' => true,
                        'autoSuspended' => $didAutoSusp,
                        'cookieCount' => 0,
                        'cookies' => [],
                        'data' => [],
                        'error' => 'UnofficialExtension',
                        'message' => 'Only the official PakFlow Chrome Web Store Extension or PakFlow Desktop App is allowed. Modified or unpacked extensions are blocked.',
                    ], 403);
                } else {
                    // Observe mode: still log foreign unpacked ID to Thief Radar so Admin catches modders immediately!
                    Helpers::recordUserActivityEvent(
                        (int)$user['id'],
                        'UNOFFICIAL_EXT',
                        $reasonTxt,
                        ['slotNumber' => $slotNumber]
                    );
                }
            }
        }
        // New Extension Protocol Kill-Switch (default OFF during testing; flip ON when launching new extension!)
        // Immediately blocks ALL old extensions (v1.x/v2.0) and plaintext downgrade attempts, while Desktop App stays allowed.
        if (!empty($policy['enforceNewExtProto'])) {
            $platCheck = Helpers::detectClientPlatform($extVerNow);
            $isDesktopClient = ($platCheck['clientType'] === 'desktop') && (stripos(Http::header('user-agent'), 'PakFlowDesktop/') !== false);
            $hasAesEncHeader = strtolower(trim(Http::header('x-pakflow-enc'))) === 'aes-gcm-1';
            if (!Helpers::isValidNewExtProtoRequest($extVerNow) || (!$isDesktopClient && !$hasAesEncHeader)) {
                $bannerVer = ltrim(trim((string)($policy['softUpdateBannerVersion'] ?? '2.0')), 'vV') ?: '2.0';
                $dlUrl = trim((string)($policy['softUpdateBannerUrl'] ?? '/downloads/latest')) ?: '/downloads/latest';
                Helpers::recordUserActivityEvent(
                    (int)$user['id'],
                    'OLD_EXT_BLOCKED',
                    "Blocked legacy extension (v" . ($extVerNow ?: 'none') . ") — New v{$bannerVer} extension required",
                    ['slotNumber' => $slotNumber]
                );
                Http::json([
                    'success' => false,
                    'outdatedExtension' => true,
                    'forceLogout' => true,
                    'flowLocked' => true,
                    'cookieCount' => 0,
                    'cookies' => [],
                    'data' => [],
                    'minVersion' => $bannerVer,
                    'latestVersion' => $bannerVer,
                    'downloadUrl' => $dlUrl,
                    'error' => 'Extension Update Required',
                    'message' => "PakFlow Extension v{$bannerVer} has been released! Please download and install the new official extension from your user panel.",
                ], 403);
            }
        }
        // Hard Always-On Extreme Bot Flood Circuit-Breaker (stops 4,000/hr bot loops from hammering VPS/PHP-FPM even in Alert mode!)
        $fetches1hNow = (int)($stats['cookieFetches1h'] ?? 0);
        $fetches5mNow = (int)($stats['cookieFetches5m'] ?? 0);
        $creditsTodayNow = (int)($stats['creditsUsedToday'] ?? 0);
        $isExtremeZeroCreditFlood = ($creditsTodayNow <= 0 && ($fetches1hNow >= 200 || $fetches5mNow >= 60));
        $isExtremeAnyFlood = ($fetches1hNow >= 500 || $fetches5mNow >= 120);
        if ($isExtremeZeroCreditFlood || $isExtremeAnyFlood) {
            header('Retry-After: 300');
            Http::json([
                'success' => false,
                'rateLimited' => true,
                'flowLocked' => true,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'error' => 'ExtremeRateLimitExceeded',
                'message' => 'Automated high-frequency cookie requests detected. Please wait 5 minutes before retrying.',
            ], 429);
        }
        if (($policy['multiSlotScrapeGuard'] ?? 'alert') !== 'throttle') {
            return;
        }
        $maxSlots = max(2, (int)($policy['maxSlotsPerHour'] ?? 4));
        $maxFetches = max(60, (int)($policy['maxCookieFetchesPerHour'] ?? 180));
        if ((int)($stats['slotsHitCount'] ?? 0) > $maxSlots || (int)($stats['cookieFetches1h'] ?? 0) > $maxFetches) {
            Http::json([
                'success' => false,
                'rateLimited' => true,
                'flowLocked' => true,
                'cookieCount' => 0,
                'cookies' => [],
                'data' => [],
                'error' => 'RateLimitExceeded',
                'message' => 'Too many server switches or cookie sync requests detected on this account. Please wait a few minutes and try again.',
            ], 429);
        }
    }

    private static function publicActiveCookie(): void
    {
        $access = Helpers::resolveSlotRequestAccess(true, true);
        if (!empty($access['forcedLogout'])) {
            Http::json($access['forcedLogout'], 401);
        }
        if (!empty($access['creditsExhausted'])) {
            Http::json([
                'success' => false, 'flowLocked' => true, 'creditsExhausted' => true,
                'cookieCount' => 0, 'cookies' => [], 'data' => [], 'activeSlots' => [],
                'message' => 'Your AI credits have reached 0. Contact support or renew your plan to continue using Google Flow.',
            ], 403);
        }
        if (!empty($access['flowLocked'])) {
            Http::json([
                'success' => true, 'flowLocked' => true, 'plan' => 'basic',
                'cookieCount' => 0, 'cookies' => [], 'data' => [],
                'message' => 'Google Flow AI is locked on Basic Plan. Upgrade to access Flow AI.',
                'activeSlots' => [],
            ]);
        }

        $rawMode = strtolower(trim((string)Http::query('mode', '')));
        $requestedSlot = Http::query('slot') ?? Http::query('id') ?? Http::query('slotNumber');
        $rotate = Http::query('rotate');
        $forceRotate = ($rotate === '1' || $rotate === 'true' || strtolower((string)$requestedSlot) === 'auto');
        $digits = preg_replace('/\D/', '', (string)$requestedSlot);
        $requestedNum = (!$forceRotate && $digits !== '') ? (int)$digits : null;
        $reqSlotRow = ($requestedNum !== null && $requestedNum >= 1 && $requestedNum <= Db::MAX_SLOT_NUMBER)
            ? Db::readSlotByNumber($requestedNum)
            : null;
        $isNanoMode = in_array($rawMode, ['nano', 'nano_banana', 'nanobanana'], true)
            || ($rawMode === '' && is_array($reqSlotRow) && Db::isNanoSlot($reqSlotRow));

        $settings = Db::readSettings();
        $poolSlots = $isNanoMode ? Db::readSlotsByMode('nano_banana') : Db::readSlotsByMode('google_flow');
        $platformAllowed = !$isNanoMode ? Helpers::getPlatformAllowedSlots($settings) : [];
        if (!$isNanoMode) {
            $poolSlots = Helpers::scopeFlowSlotsForClient($poolSlots, $settings, null, $access['user'] ?? null);
        }
        $scopedAllowedNums = array_map(static fn($s): int => (int)($s['slotNumber'] ?? 0), $poolSlots);
        usort($poolSlots, fn($a, $b) => ((int)$a['slotNumber']) <=> ((int)$b['slotNumber']));
        $healthyActiveSlots = array_values(array_filter($poolSlots, fn($s) => ($s['status'] ?? '') === 'ACTIVE' && count($s['cookies'] ?? []) >= 3));
        $activeSlots = !empty($healthyActiveSlots)
            ? $healthyActiveSlots
            : array_values(array_filter($poolSlots, fn($s) => ($s['status'] ?? '') === 'ACTIVE' && !empty($s['cookies'])));

        $activeSlot = null;
        $assignedIndex = 0;
        $forcedTrialSlots = !$isNanoMode ? Helpers::getSiteTrialAssignedSlots($access['user'] ?? null, $settings) : [];
        $forcedTrialSlot = !$isNanoMode ? Helpers::getSiteTrialAssignedSlot($access['user'] ?? null, $settings) : 0;
        if (!empty($forcedTrialSlots)) {
            $allFlowForTrial = Db::readSlotsByMode('google_flow');
            if ($requestedNum === null || !in_array((int)$requestedNum, $forcedTrialSlots, true)) {
                $requestedNum = $forcedTrialSlot;
            }
            $forceRotate = false;
            $poolSlots = array_values(array_filter($allFlowForTrial, fn($s) => in_array((int)$s['slotNumber'], $forcedTrialSlots, true)));
            $activeSlots = array_values(array_filter($poolSlots, fn($s) => !empty($s['cookies'])));
        } elseif (!$isNanoMode && $requestedNum !== null && !empty($scopedAllowedNums) && !in_array((int)$requestedNum, $scopedAllowedNums, true)) {
            // Platform / Per-User slot isolation: silently remap disallowed slot request to this user's assigned slot
            $requestedNum = null;
        }
        if (!$forceRotate && $requestedNum !== null) {
            foreach ($poolSlots as $s) {
                if ((int)$s['slotNumber'] === $requestedNum && !empty($s['cookies'])) {
                    $activeSlot = $s;
                    break;
                }
            }
            if ($activeSlot && !empty($activeSlots)) {
                foreach ($activeSlots as $idx => $as) {
                    if ((int)$as['slotNumber'] === (int)$activeSlot['slotNumber']) {
                        $assignedIndex = $idx;
                        break;
                    }
                }
            }
        }
        if (!$activeSlot && $isNanoMode) {
            $rr = self::pickRoundRobinNanoSlot($poolSlots);
            $activeSlot = $rr['slot'];
            $assignedIndex = $rr['assignedIndex'];
        }
        $assignedMeta = null;
        if (!$activeSlot && !$isNanoMode && !empty($activeSlots)) {
            $assigned = Helpers::computeUserAssignedSlot($access['user'] ?? null, $poolSlots);
            $assignedMeta = $assigned;
            $assignedNum = (int)($assigned['defaultSlot'] ?? 0);
            foreach ($activeSlots as $idx => $as) {
                if ((int)$as['slotNumber'] === $assignedNum) {
                    $activeSlot = $as;
                    $assignedIndex = $idx;
                    break;
                }
            }
            if (!$activeSlot) {
                $activeSlot = $activeSlots[0];
            }
        }
        if (!$activeSlot) {
            foreach ($poolSlots as $s) {
                if (!empty($s['cookies'])) {
                    $activeSlot = $s;
                    break;
                }
            }
        }
        if (!$activeSlot) {
            foreach ($poolSlots as $s) {
                if (($s['status'] ?? '') === 'ACTIVE') {
                    $activeSlot = $s;
                    break;
                }
            }
            $activeSlot = $activeSlot ?? ($poolSlots[0] ?? null);
        }

        if (!$activeSlot) {
            Http::json([
                'success' => true,
                'slotNumber' => $isNanoMode ? 11 : 1,
                'name' => $isNanoMode ? 'Server 11 (Nano Banana Pro)' : 'Server 1',
                'mode' => $isNanoMode ? 'nano_banana' : 'google_flow',
                'cookieCount' => 0,
                'updatedAt' => null,
                'cookies' => [],
                'activeCount' => 0,
                'activeSlots' => [],
            ]);
        }

        self::enforceCookieScrapeGuard($access['user'] ?? null, (int)($activeSlot['slotNumber'] ?? 0), '/cookies/active');

        $activeSlotsOut = array_map(fn($s) => [
            'slotNumber' => $s['slotNumber'],
            'name' => $s['name'],
            'cookieCount' => $s['cookieCount'],
            'id' => 'slot_' . $s['slotNumber'],
            'updatedAt' => $s['updatedAt'] ?? null,
        ], $activeSlots);

        $activeCookies = $activeSlot['cookies'] ?? [];
        Http::json(self::applyOptInCookieEncryption([
            'success' => true,
            'mode' => $isNanoMode ? 'nano_banana' : 'google_flow',
            'slotNumber' => $activeSlot['slotNumber'],
            'assignedIndex' => $assignedIndex,
            'assignedOrder' => $assignedIndex + 1,
            'assignedServer' => $assignedMeta,
            'name' => $activeSlot['name'],
            'cookieCount' => $activeSlot['cookieCount'],
            'updatedAt' => $activeSlot['updatedAt'] ?? null,
            'versionTs' => (int)($activeSlot['versionTs'] ?? 0),
            'cookies' => $activeCookies,
            'data' => $activeCookies,
            'activeCount' => count($activeSlots),
            'activeSlots' => $activeSlotsOut,
            'file' => [
                'id' => 'slot_' . $activeSlot['slotNumber'],
                'filename' => 'account_' . $activeSlot['slotNumber'] . '.json',
                'cookieCount' => $activeSlot['cookieCount'],
                'name' => $activeSlot['name'],
            ],
        ], $activeCookies));
    }

    private static function publicAllTools(): void
    {
        Http::json([
            'success' => false,
            'disabled' => true,
            'error' => 'ToolDisabled',
            'message' => 'AI Chat Tools have been removed. Only Google Flow is active.',
            'tools' => [],
            'counts' => [],
        ], 410);
    }

    private static function publicToolCookie(string $rawToolKey): void
    {
        Http::json([
            'success' => false,
            'disabled' => true,
            'error' => 'ToolDisabled',
            'message' => 'This tool has been removed. Only Google Flow is active.',
            'cookies' => [],
            'data' => [],
        ], 410);
    }

    private static function publicCookieById(string $id): void
    {
        if (isset(self::TOOL_KEY_MAP[strtolower($id)])) {
            Http::json([
                'success' => false, 'disabled' => true, 'error' => 'ToolDisabled',
                'message' => 'This tool has been removed. Only Google Flow is active.',
                'cookies' => [], 'data' => [],
            ], 410);
        }
        $access = Helpers::resolveSlotRequestAccess(true, true);
        if (!empty($access['forcedLogout'])) {
            Http::json($access['forcedLogout'], 401);
        }
        if (!empty($access['creditsExhausted'])) {
            Http::json([
                'success' => false, 'flowLocked' => true, 'creditsExhausted' => true,
                'cookieCount' => 0, 'cookies' => [], 'data' => [],
                'message' => 'Your AI credits have reached 0. Contact support or renew your plan to continue using Google Flow.',
            ], 403);
        }
        if (!empty($access['flowLocked'])) {
            Http::json([
                'success' => true, 'flowLocked' => true, 'plan' => 'basic',
                'cookieCount' => 0, 'cookies' => [], 'data' => [],
                'message' => 'Google Flow AI is locked on Basic Plan. Upgrade to access Flow AI.',
            ]);
        }

        $num = str_starts_with($id, 'slot_') ? (int)substr($id, 5) : (ctype_digit($id) ? (int)$id : 0);
        $initialTarget = ($num >= 1 && $num <= Db::MAX_SLOT_NUMBER) ? Db::readSlotByNumber($num) : null;
        if ($initialTarget && !Db::isNanoSlot($initialTarget)) {
            $settings = Db::readSettings();
            $forcedTrialSlots = Helpers::getSiteTrialAssignedSlots($access['user'] ?? null, $settings);
            $forcedTrialSlot = Helpers::getSiteTrialAssignedSlot($access['user'] ?? null, $settings);
            if (!empty($forcedTrialSlots)) {
                if (!in_array($num, $forcedTrialSlots, true) && $forcedTrialSlot >= 1) {
                    $num = $forcedTrialSlot;
                    $initialTarget = Db::readSlotByNumber($num);
                }
            } else {
                $resellerAllowed = Helpers::getResellerAssignedSlots($access['user'] ?? null, $settings);
                $platformAllowed = Helpers::getPlatformAllowedSlots($settings);
                $perUserLim = Helpers::getPerUserSlotCountLimit($settings, $access['user'] ?? null);
                if (!empty($resellerAllowed) || !empty($platformAllowed) || $perUserLim > 0) {
                    $platScopedMeta = Helpers::scopeFlowSlotsForClient(Db::readSlotsMetaByMode('google_flow'), $settings, null, $access['user'] ?? null);
                    $allowedForThisUser = array_map(static fn($s): int => (int)($s['slotNumber'] ?? 0), $platScopedMeta);
                    if (!empty($allowedForThisUser) && !in_array($num, $allowedForThisUser, true)) {
                        $platAssigned = Helpers::computeUserAssignedSlot($access['user'] ?? null, $platScopedMeta, $settings);
                        $remappedNum = (int)($platAssigned['defaultSlot'] ?? ($allowedForThisUser[0] ?? 0));
                        if ($remappedNum >= 1 && $remappedNum <= Db::MAX_SLOT_NUMBER) {
                            $num = $remappedNum;
                            $initialTarget = Db::readSlotByNumber($num);
                        }
                    }
                }
            }
        }
        $targetSlot = $initialTarget;
        if ($targetSlot) {
            $resolvedSlot = $targetSlot;
            if (Db::isNanoSlot($targetSlot) && empty($targetSlot['cookies'])) {
                $nanoPool = Db::readSlotsByMode('nano_banana');
                $rr = self::pickRoundRobinNanoSlot($nanoPool);
                if ($rr['slot']) {
                    $resolvedSlot = $rr['slot'];
                }
            }
            $vts = (int)($resolvedSlot['versionTs'] ?? 0);
            if ($vts > 0) {
                $etag = 'W/"slot-' . $resolvedSlot['slotNumber'] . '-' . $vts . '"';
                header('ETag: ' . $etag);
                if (Http::header('if-none-match') === $etag) {
                    if (!empty($access['user']) && is_array($access['user'])) {
                        Helpers::recordLiveActivity($access['user'], [
                            'endpoint' => '/cookies/' . $id . ':304',
                            'isEtag304' => true,
                            'slotNumber' => (int)$resolvedSlot['slotNumber'],
                        ]);
                    }
                    http_response_code(304);
                    exit;
                }
            }
            self::enforceCookieScrapeGuard($access['user'] ?? null, (int)($resolvedSlot['slotNumber'] ?? 0), '/cookies/' . $id, $vts);
            $cnt = (int)($resolvedSlot['cookieCount'] ?? count($resolvedSlot['cookies'] ?? []));
            $slotCookies = $resolvedSlot['cookies'] ?? [];
            $resolvedMode = Db::getSlotMode($resolvedSlot);
            Http::json(self::applyOptInCookieEncryption([
                'success' => true,
                'mode' => $resolvedMode,
                'slotNumber' => $resolvedSlot['slotNumber'],
                'versionTs' => $vts,
                'data' => $slotCookies,
                'cookies' => $slotCookies,
                'file' => [
                    'id' => 'slot_' . $resolvedSlot['slotNumber'],
                    'filename' => 'account_' . $resolvedSlot['slotNumber'] . '.json',
                    'cookieCount' => $cnt,
                    'name' => $resolvedSlot['name'],
                    'serverType' => Helpers::getSlotTypeTag((int)$resolvedSlot['slotNumber'], (string)($resolvedSlot['serverType'] ?? '')),
                ],
            ], $slotCookies));
        }
        Http::json(['success' => false, 'error' => "Session '$id' not found."], 404);
    }

    private static function publicPrompts(): void
    {
        $category = Http::query('category');
        $sort = Http::query('sort');
        $q = Http::query('q') ?? Http::query('search') ?? '';
        $offset = max(0, (int)Http::query('offset', 0));
        $limit = max(1, min(2000, (int)Http::query('limit', 1000)));

        $all = Db::readPrompts();
        $rev = Db::getPromptsRevision();
        $catKey = ($category && $category !== 'all') ? strtolower((string)$category) : 'all';
        $sortKey = ($sort === 'popular' || $sort === 'featured') ? $sort : 'latest';
        $queryTerm = strtolower(trim((string)$q));

        $etag = "W/\"pr-$rev-$catKey-$sortKey-$queryTerm-$offset-$limit\"";
        header('Cache-Control: public, max-age=30, stale-while-revalidate=120');
        header("ETag: $etag");
        if (Http::header('if-none-match') === $etag) {
            http_response_code(304);
            exit;
        }

        $filtered = $catKey === 'all'
            ? $all
            : array_values(array_filter($all, fn($p) => strtolower((string)($p['category'] ?? '')) === $catKey));

        if ($sortKey === 'popular') {
            usort($filtered, fn($a, $b) => ((int)($b['views'] ?? 0)) <=> ((int)($a['views'] ?? 0)));
        } elseif ($sortKey === 'featured') {
            usort($filtered, fn($a, $b) => ((int)($b['likes'] ?? 0)) <=> ((int)($a['likes'] ?? 0)));
        } else {
            usort($filtered, function ($a, $b) {
                $ta = !empty($a['createdAt']) ? (strtotime((string)$a['createdAt']) ?: 0) : 0;
                $tb = !empty($b['createdAt']) ? (strtotime((string)$b['createdAt']) ?: 0) : 0;
                return $tb <=> $ta;
            });
        }

        if ($queryTerm !== '') {
            $filtered = array_values(array_filter($filtered, function ($p) use ($queryTerm) {
                return str_contains(strtolower((string)($p['title'] ?? '')), $queryTerm)
                    || str_contains(strtolower((string)($p['prompt'] ?? '')), $queryTerm)
                    || str_contains(strtolower((string)($p['model'] ?? '')), $queryTerm);
            }));
        }

        $total = count($filtered);
        $paginated = array_slice($filtered, $offset, $limit);
        $nextOffset = $offset + $limit;
        $hasMore = $nextOffset < $total;

        Http::json([
            'success' => true,
            'items' => $paginated,
            'total' => $total,
            'nextOffset' => $hasMore ? $nextOffset : null,
            'hasMore' => $hasMore,
        ]);
    }

    private static function adminCreatePrompt(): void
    {
        $body = Http::body();
        $decodedPrompt = Db::decodeWafSafeText($body['prompt'] ?? '');
        $decodedTitle = Db::decodeWafSafeText($body['title'] ?? '');
        if (!$decodedPrompt || trim((string)$decodedPrompt) === '') {
            Http::json(['error' => 'ValidationError', 'message' => 'Prompt text is required'], 400);
        }

        $finalImageUrl = $body['image'] ?? '/flowbypak-logo.png';
        if (!empty($body['imageData'])) {
            $validImg = Helpers::decodeValidBase64Image($body['imageData']);
            if (!$validImg) {
                Http::json(['error' => 'InvalidImage', 'message' => 'Only genuine PNG, JPG, WEBP, or GIF images are allowed.'], 400);
            }
            $root = dirname(__DIR__, 2);
            $pubDir = "$root/public/uploads/prompts";
            $distDir = "$root/dist/uploads/prompts";
            if (!is_dir($pubDir)) @mkdir($pubDir, 0775, true);
            if (!is_dir($distDir)) @mkdir($distDir, 0775, true);
            $base = preg_replace('/[^a-zA-Z0-9_-]/', '', preg_replace('/\.[^.]+$/', '', (string)($body['imageName'] ?? 'prompt')) ?? 'prompt');
            $cleanBase = substr($base ?: 'prompt', 0, 40);
            $safeName = (int)round(microtime(true) * 1000) . "-$cleanBase.{$validImg['ext']}";
            file_put_contents("$pubDir/$safeName", $validImg['buffer']);
            if (is_dir($distDir)) {
                file_put_contents("$distDir/$safeName", $validImg['buffer']);
            }
            $finalImageUrl = "/uploads/prompts/$safeName";
        }

        $prompts = Db::readPrompts();
        $newPrompt = [
            'id' => 'p-' . (int)round(microtime(true) * 1000),
            'title' => $decodedTitle ? trim((string)$decodedTitle) : 'Creative AI Prompt',
            'prompt' => trim((string)$decodedPrompt),
            'category' => $body['category'] ?? 'general',
            'model' => $body['model'] ?? 'Veo 3.1 & Flux',
            'mediaType' => 'image',
            'image' => $finalImageUrl,
            'images' => [$finalImageUrl],
            'width' => 1024,
            'height' => 1024,
            'likes' => random_int(50, 249),
            'views' => random_int(150, 649),
            'author' => [
                'name' => 'Flow by Pak',
                'username' => 'pakflow',
                'avatar' => '/flowbypak-logo.png',
                'profileUrl' => '#',
            ],
            'createdAt' => Db::isoNow(),
        ];

        array_unshift($prompts, $newPrompt);
        Db::writePrompts($prompts);
        Http::json(['success' => true, 'message' => 'Prompt uploaded successfully', 'prompt' => $newPrompt]);
    }

    private static function adminDeletePrompt(string $id): void
    {
        $prompts = Db::readPrompts();
        $target = null;
        $filtered = [];
        foreach ($prompts as $p) {
            if ((string)($p['id'] ?? '') === $id) {
                $target = $p;
            } else {
                $filtered[] = $p;
            }
        }
        if (count($filtered) === count($prompts)) {
            Http::json(['error' => 'NotFound', 'message' => 'Prompt not found'], 404);
        }
        Db::writePrompts($filtered);

        if (!empty($target['image']) && str_starts_with((string)$target['image'], '/uploads/prompts/')) {
            $fileName = basename((string)$target['image']);
            $stillUsed = false;
            foreach ($filtered as $p) {
                if (($p['image'] ?? '') === $target['image']) {
                    $stillUsed = true;
                    break;
                }
            }
            if (!$stillUsed && $fileName !== '') {
                $root = dirname(__DIR__, 2);
                foreach (["$root/public/uploads/prompts/$fileName", "$root/dist/uploads/prompts/$fileName"] as $full) {
                    if (is_file($full)) {
                        @unlink($full);
                    }
                }
            }
        }
        Http::json(['success' => true, 'message' => 'Prompt deleted successfully']);
    }

    private static function synthesizeTts(): void
    {
        $body = Http::body();
        $text = (string)($body['text'] ?? '');
        if (trim($text) === '') {
            Http::json(['error' => 'Text is required'], 400);
        }
        try {
            $mp3 = PakTts::synthesizePakTtsEdgeNeural([
                'text' => $text,
                'voice' => (string)($body['voice'] ?? 'en-US-AvaMultilingualNeural'),
                'rate' => $body['rate'] ?? 1,
                'pitch' => $body['pitch'] ?? 0,
                'volume' => $body['volume'] ?? 0,
            ]);
            header('Content-Type: audio/mpeg');
            header('Content-Length: ' . strlen($mp3));
            header('Cache-Control: no-store');
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            echo $mp3;
            exit;
        } catch (\Throwable $e) {
            Http::json(['error' => 'SynthesisFailed', 'message' => $e->getMessage() ?: 'Failed to synthesize neural voice'], 502);
        }
    }
}
