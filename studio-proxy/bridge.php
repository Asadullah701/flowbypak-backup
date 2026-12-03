<?php
declare(strict_types=1);

// CLI-only bridge for studio-proxy/server.js (never exposed over HTTP)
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
    if (\App\Helpers::isPlanBasicOrLocked($user['plan'] ?? 'basic') && !\App\Helpers::isDemoUser($user)) {
        echo json_encode(['ok' => false, 'message' => 'Active Pro, Max, or Free Trial plan required to use PakFlow Studio.']);
        exit(0);
    }
    if (\App\Helpers::isUserPlanExpired($user)) {
        echo json_encode(['ok' => false, 'message' => 'Your plan has expired. Please renew to continue.']);
        exit(0);
    }
    if ((int)($user['credits'] ?? 0) <= 0 && strtolower((string)($user['plan'] ?? '')) !== 'max') {
        echo json_encode(['ok' => false, 'message' => 'Your AI credits have reached 0.']);
        exit(0);
    }

    $settings = \App\Db::readSettings();
    $slots = \App\Db::readSlotsByRange(1, 10);
    $assigned = \App\Helpers::computeUserAssignedSlot($user, $slots, $settings);
    $slotNum = max(1, min(10, (int)($assigned['defaultSlot'] ?? 1)));

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int)($user['id'] ?? 0),
            'email' => (string)($user['email'] ?? $email),
            'name' => (string)($user['name'] ?? $email),
            'plan' => strtolower((string)($user['plan'] ?? 'pro')),
            'isAdmin' => false,
            'slotNumber' => $slotNum,
        ],
    ]);
    exit(0);
}

if ($action === 'slot') {
    $slotNum = max(1, min(10, (int)($argv[2] ?? 1)));
    $slot = \App\Db::readSlotByNumber($slotNum);
    $cookies = is_array($slot['cookies'] ?? null) ? $slot['cookies'] : [];
    if (empty($cookies)) {
        // Fallback to first active slot with cookies
        foreach (\App\Db::readSlotsByRange(1, 10) as $s) {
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
    echo json_encode([
        'ok' => !empty($pairs),
        'slotNumber' => $slotNum,
        'cookieCount' => count($pairs),
        'cookieHeader' => implode('; ', array_values($pairs)),
        'sapisid' => isset($pairs['SAPISID']) ? substr($pairs['SAPISID'], strlen('SAPISID=')) : (isset($pairs['__Secure-3PAPISID']) ? substr($pairs['__Secure-3PAPISID'], strlen('__Secure-3PAPISID=')) : ''),
    ]);
    exit(0);
}

if ($action === 'slots') {
    $out = [];
    foreach (\App\Db::readSlotsByRange(1, 10) as $s) {
        $cnt = (int)($s['cookieCount'] ?? count($s['cookies'] ?? []));
        if (($s['status'] ?? '') === 'ACTIVE' && $cnt > 0) {
            $out[] = [
                'slotNumber' => (int)$s['slotNumber'],
                'name' => (string)($s['name'] ?? ('Slot ' . $s['slotNumber'])),
                'cookieCount' => $cnt,
            ];
        }
    }
    usort($out, static fn($a, $b) => $a['slotNumber'] <=> $b['slotNumber']);
    echo json_encode(['ok' => true, 'slots' => $out]);
    exit(0);
}

echo json_encode(['ok' => false, 'message' => 'Unknown action']);
