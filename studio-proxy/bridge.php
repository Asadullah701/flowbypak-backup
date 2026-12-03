<?php
declare(strict_types=1);

// CLI-only isolated bridge for studio-proxy/ (never exposed over HTTP; main flowbypak.com files stay 100% untouched)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
require_once $root . '/src/Env.php';
require_once $root . '/src/Database.php';
require_once $root . '/src/Db.php';
require_once $root . '/src/Helpers.php';

\App\Env::load($root);

$action = $argv[1] ?? '';

$findUserById = static function (int $uid): ?array {
    if ($uid <= 0) {
        return null;
    }
    if (\App\Database::isEnabled()) {
        return \App\Db::findUserByIdMysql($uid);
    }
    foreach (\App\Db::readUsers() as $u) {
        if ((int)($u['id'] ?? 0) === $uid) {
            return $u;
        }
    }
    return null;
};

if ($action === 'login') {
    $raw = stream_get_contents(STDIN);
    $in = json_decode((string)$raw, true);
    $email = \App\Db::sanitizeEmail($in['email'] ?? '');
    $password = (string)($in['password'] ?? '');
    if ($email === '' || $password === '') {
        echo json_encode(['ok' => false, 'message' => 'Email and password are required']);
        exit(0);
    }

    // Allow Admin login for quick testing
    if ($email === strtolower(\App\Helpers::ADMIN_EMAIL) && $password === \App\Helpers::ADMIN_PASSWORD) {
        echo json_encode([
            'ok' => true,
            'user' => [
                'id' => 0,
                'email' => $email,
                'name' => 'PakFlow Admin',
                'plan' => 'max',
                'credits' => 999999,
                'creditsTotal' => 999999,
                'daysRemaining' => 365,
                'isAdmin' => true,
                'slotNumber' => 1,
            ],
        ]);
        exit(0);
    }

    $user = \App\Database::isEnabled()
        ? \App\Db::findUserByLoginIdentifierMysql($email)
        : null;
    if (!$user && !\App\Database::isEnabled()) {
        $users = \App\Db::readUsers();
        $idx = \App\Helpers::findUserIndexByLoginIdentifier($users, $email);
        if ($idx !== -1) {
            $user = $users[$idx];
        }
    }

    if (!$user || !\App\Db::verifyPassword($password, $user['passwordHash'] ?? '', (string)($user['plainPasswordHint'] ?? ''), (string)($user['email'] ?? ''))) {
        echo json_encode(['ok' => false, 'message' => 'Invalid email or password']);
        exit(0);
    }
    if (($user['status'] ?? '') === 'suspended' || !empty($user['isLocked'])) {
        echo json_encode(['ok' => false, 'message' => 'Your account is suspended. Contact support.']);
        exit(0);
    }
    $cdUntil = (int)($user['cooldownUntilTs'] ?? 0);
    if ($cdUntil > time()) {
        $rem = max(1, $cdUntil - time());
        $mins = (int)ceil($rem / 60);
        echo json_encode(['ok' => false, 'message' => "Account is in a temporary cooldown ({$mins}m remaining)."]);
        exit(0);
    }
    if (\App\Helpers::isPlanBasicOrLocked($user['plan'] ?? 'basic') && !\App\Helpers::isDemoUser($user)) {
        echo json_encode(['ok' => false, 'message' => 'Active Pro, Max, or Free Trial plan required to use PakFlow Web Studio.']);
        exit(0);
    }
    if (\App\Helpers::isUserPlanExpired($user)) {
        echo json_encode(['ok' => false, 'message' => 'Your plan has expired. Please renew to continue.']);
        exit(0);
    }

    $settings = \App\Db::readSettings();
    $slots = \App\Db::readSlotsByRange(1, 10);
    $assigned = \App\Helpers::computeUserAssignedSlot($user, $slots, $settings);
    $slotNum = max(1, min(10, (int)($assigned['defaultSlot'] ?? 1)));
    $credRem = max(0, (int)($user['credits'] ?? 0));
    $credTot = max($credRem, (int)($user['creditsTotal'] ?? 45000));

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int)($user['id'] ?? 0),
            'email' => (string)($user['email'] ?? $email),
            'name' => (string)($user['name'] ?? $email),
            'plan' => strtolower((string)($user['plan'] ?? 'pro')),
            'credits' => $credRem,
            'creditsTotal' => $credTot,
            'daysRemaining' => \App\Db::calculateDaysRemaining($user['planExpiresAt'] ?? null),
            'isAdmin' => false,
            'slotNumber' => $slotNum,
        ],
    ]);
    exit(0);
}

if ($action === 'user') {
    $uid = (int)($argv[2] ?? 0);
    if ($uid === 0) {
        echo json_encode([
            'ok' => true,
            'user' => [
                'id' => 0,
                'email' => strtolower(\App\Helpers::ADMIN_EMAIL),
                'name' => 'PakFlow Admin',
                'plan' => 'max',
                'credits' => 999999,
                'creditsTotal' => 999999,
                'daysRemaining' => 365,
                'isAdmin' => true,
            ],
        ]);
        exit(0);
    }
    $user = $findUserById($uid);
    if (!$user) {
        echo json_encode(['ok' => false, 'message' => 'User not found']);
        exit(0);
    }
    if (($user['status'] ?? '') === 'suspended' || !empty($user['isLocked'])) {
        echo json_encode(['ok' => false, 'suspended' => true, 'message' => 'Your account is suspended.']);
        exit(0);
    }
    $cdUntil = (int)($user['cooldownUntilTs'] ?? 0);
    if ($cdUntil > time()) {
        $mins = (int)ceil(($cdUntil - time()) / 60);
        echo json_encode(['ok' => false, 'cooldown' => true, 'message' => "Account cooldown active ({$mins}m remaining)."]);
        exit(0);
    }
    if (\App\Helpers::isUserPlanExpired($user)) {
        echo json_encode(['ok' => false, 'expired' => true, 'message' => 'Your plan has expired.']);
        exit(0);
    }
    $credRem = max(0, (int)($user['credits'] ?? 0));
    $credTot = max($credRem, (int)($user['creditsTotal'] ?? 45000));
    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int)$user['id'],
            'email' => (string)($user['email'] ?? ''),
            'name' => (string)($user['name'] ?? ''),
            'plan' => strtolower((string)($user['plan'] ?? 'pro')),
            'credits' => $credRem,
            'creditsTotal' => $credTot,
            'daysRemaining' => \App\Db::calculateDaysRemaining($user['planExpiresAt'] ?? null),
            'isAdmin' => false,
        ],
    ]);
    exit(0);
}

if ($action === 'deduct' || $action === 'refund') {
    $uid = (int)($argv[2] ?? 0);
    $amount = max(1, min(500, (int)($argv[3] ?? 20)));
    if ($uid === 0) {
        echo json_encode(['ok' => true, 'credits' => 999999, 'creditsTotal' => 999999, 'amount' => $amount]);
        exit(0);
    }
    $isRefund = ($action === 'refund');
    if (\App\Database::isEnabled()) {
        $user = \App\Db::findUserByIdMysql($uid);
        if (!$user) {
            echo json_encode(['ok' => false, 'message' => 'User not found']);
            exit(0);
        }
        $cur = max(0, (int)($user['credits'] ?? 0));
        $tot = max($cur, (int)($user['creditsTotal'] ?? 45000));
        if (!$isRefund && $cur < $amount) {
            echo json_encode(['ok' => false, 'insufficient' => true, 'credits' => $cur, 'message' => "Not enough credits (need {$amount}, have {$cur})."]);
            exit(0);
        }
        $pdo = \App\Database::pdo();
        $nowIso = \App\Db::isoNow();
        if ($isRefund) {
            $stmt = $pdo->prepare('UPDATE users SET credits = LEAST(GREATEST(credits_total, 45000), credits + ?), updated_at = ? WHERE id = ?');
            $stmt->execute([$amount, $nowIso, $uid]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET credits = GREATEST(0, credits - ?), updated_at = ? WHERE id = ? AND credits >= ?');
            $stmt->execute([$amount, $nowIso, $uid, $amount]);
            if ($stmt->rowCount() <= 0) {
                echo json_encode(['ok' => false, 'insufficient' => true, 'credits' => $cur, 'message' => "Not enough credits (need {$amount})."]);
                exit(0);
            }
        }
        $fresh = \App\Db::findUserByIdMysql($uid);
        $nextCred = $fresh ? max(0, (int)($fresh['credits'] ?? 0)) : ($isRefund ? min($tot, $cur + $amount) : max(0, $cur - $amount));
        if (!$isRefund && $fresh) {
            \App\Helpers::recordLiveActivity($fresh, [
                'endpoint' => '/studio/generate',
                'isCookieFetch' => false,
                'creditsUsedDelta' => $amount,
            ]);
        }
        echo json_encode(['ok' => true, 'credits' => $nextCred, 'creditsTotal' => $tot, 'amount' => $amount]);
        exit(0);
    }

    $users = \App\Db::readUsers();
    $idx = -1;
    foreach ($users as $i => $u) {
        if ((int)($u['id'] ?? 0) === $uid) {
            $idx = $i;
            break;
        }
    }
    if ($idx === -1) {
        echo json_encode(['ok' => false, 'message' => 'User not found']);
        exit(0);
    }
    $cur = max(0, (int)($users[$idx]['credits'] ?? 0));
    $tot = max($cur, (int)($users[$idx]['creditsTotal'] ?? 45000));
    if (!$isRefund && $cur < $amount) {
        echo json_encode(['ok' => false, 'insufficient' => true, 'credits' => $cur, 'message' => "Not enough credits (need {$amount}, have {$cur})."]);
        exit(0);
    }
    $nextCred = $isRefund ? min($tot, $cur + $amount) : max(0, $cur - $amount);
    $users[$idx]['credits'] = $nextCred;
    $users[$idx]['updatedAt'] = \App\Db::isoNow();
    \App\Db::writeUsers($users);
    echo json_encode(['ok' => true, 'credits' => $nextCred, 'creditsTotal' => $tot, 'amount' => $amount]);
    exit(0);
}

if ($action === 'slot' || $action === 'slot_raw') {
    $slotNum = max(1, min(15, (int)($argv[2] ?? 1)));
    $slot = \App\Db::readSlotByNumber($slotNum);
    $cookies = is_array($slot['cookies'] ?? null) ? $slot['cookies'] : [];
    if (empty($cookies)) {
        foreach (\App\Db::readSlotsByRange(1, 15) as $s) {
            if (($s['status'] ?? '') === 'ACTIVE' && !empty($s['cookies'])) {
                $slot = $s;
                $cookies = $s['cookies'];
                $slotNum = (int)$s['slotNumber'];
                break;
            }
        }
    }
    $pairs = [];
    foreach ($cookies as $c) {
        if (!empty($c['name']) && isset($c['value'])) {
            $pairs[(string)$c['name']] = (string)$c['name'] . '=' . (string)$c['value'];
        }
    }
    $out = [
        'ok' => !empty($pairs),
        'slotNumber' => $slotNum,
        'cookieCount' => count($pairs),
        'cookieHeader' => implode('; ', array_values($pairs)),
        'sapisid' => isset($pairs['SAPISID']) ? substr($pairs['SAPISID'], strlen('SAPISID=')) : (isset($pairs['__Secure-3PAPISID']) ? substr($pairs['__Secure-3PAPISID'], strlen('__Secure-3PAPISID=')) : ''),
    ];
    if ($action === 'slot_raw') {
        $out['cookies'] = $cookies;
        $out['updatedAt'] = $slot['updatedAt'] ?? null;
    }
    echo json_encode($out);
    exit(0);
}

if ($action === 'slots') {
    $out = [];
    foreach (\App\Db::readSlotsByRange(1, 15) as $s) {
        $cnt = (int)($s['cookieCount'] ?? count($s['cookies'] ?? []));
        if (($s['status'] ?? '') === 'ACTIVE' && $cnt > 0) {
            $out[] = [
                'slotNumber' => (int)$s['slotNumber'],
                'name' => (string)($s['name'] ?? ('Slot ' . $s['slotNumber'])),
                'mode' => ((int)$s['slotNumber'] >= 11) ? 'nano_banana' : 'google_flow',
                'cookieCount' => $cnt,
                'updatedAt' => $s['updatedAt'] ?? null,
            ];
        }
    }
    usort($out, static fn($a, $b) => $a['slotNumber'] <=> $b['slotNumber']);
    echo json_encode(['ok' => true, 'slots' => $out]);
    exit(0);
}

echo json_encode(['ok' => false, 'message' => 'Unknown action']);
