<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/wallet.php';

/**
 * Register a new user.
 * Returns ['ok'=>true, 'user_id'=>x] or ['ok'=>false, 'msg'=>'...']
 */
function register_user(
    string $username,
    string $phone,
    string $password,
    string $referralCode = ''
): array {
    $username = trim($username);
    $phone    = trim($phone);

    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['ok' => false, 'msg' => 'Username must be 3–50 characters'];
    }
    if (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
        return ['ok' => false, 'msg' => 'Invalid phone number'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'msg' => 'Password must be at least 8 characters'];
    }

    $pdo = db();

    // Check uniqueness
    $st = $pdo->prepare('SELECT id FROM users WHERE username = ? OR phone = ?');
    $st->execute([$username, $phone]);
    if ($st->fetch()) {
        return ['ok' => false, 'msg' => 'Username or phone already registered'];
    }

    // Resolve referrer
    $referredBy = null;
    if ($referralCode !== '') {
        $st2 = $pdo->prepare('SELECT id FROM users WHERE referral_code = ?');
        $st2->execute([$referralCode]);
        $ref = $st2->fetch();
        if ($ref) $referredBy = (int)$ref['id'];
    }

    // Generate unique referral code
    do {
        $myCode = strtoupper(substr(bin2hex(random_bytes(6)), 0, 8));
        $st3 = $pdo->prepare('SELECT id FROM users WHERE referral_code = ?');
        $st3->execute([$myCode]);
    } while ($st3->fetch());

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    try {
        $pdo->beginTransaction();

        $pdo->prepare(
            'INSERT INTO users (username, phone, password_hash, referral_code, referred_by)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$username, $phone, $hash, $myCode, $referredBy]);

        $userId = (int)$pdo->lastInsertId();

        // Referral registration bonus (if configured)
        $regBonus = (float)cfg('referral_reg_bonus', '0');
        if ($regBonus > 0 && $referredBy) {
            wallet_credit($referredBy, $regBonus, 'referral_bonus', 0, null,
                "Referral registration bonus — new user #{$userId}");
            $pdo->prepare(
                'INSERT INTO referral_bonuses (referrer_id, referee_id, trigger_event, amount)
                 VALUES (?, ?, "registration", ?)'
            )->execute([$referredBy, $userId, $regBonus]);
        }

        $pdo->commit();
        return ['ok' => true, 'user_id' => $userId, 'referral_code' => $myCode];

    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('register_user: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'Registration failed. Please try again.'];
    }
}
