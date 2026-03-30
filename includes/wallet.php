<?php
/**
 * Wallet Service
 * All balance changes MUST go through these functions.
 * Every operation is wrapped in a transaction and logged.
 */

require_once __DIR__ . '/db.php';

/**
 * Credit a user's balance and record the transaction.
 * Must be called inside an existing DB transaction.
 */
function wallet_credit(
    int    $userId,
    float  $amount,
    string $type,
    float  $fee     = 0.0,
    ?int   $refId   = null,
    string $note    = ''
): float {
    $pdo = db();
    // Lock the row
    $st = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $st->execute([$userId]);
    $row = $st->fetch();
    if (!$row) throw new RuntimeException("User $userId not found");

    $newBalance = round((float)$row['balance'] + $amount, 2);

    $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')
        ->execute([$newBalance, $userId]);

    $pdo->prepare(
        'INSERT INTO wallet_transactions
            (user_id, type, amount, fee, balance_after, ref_id, note)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$userId, $type, $amount, $fee, $newBalance, $refId, $note]);

    return $newBalance;
}

/**
 * Debit a user's balance. Throws if insufficient funds.
 * Must be called inside an existing DB transaction.
 */
function wallet_debit(
    int    $userId,
    float  $amount,
    string $type,
    float  $fee     = 0.0,
    ?int   $refId   = null,
    string $note    = ''
): float {
    $pdo = db();
    $st = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $st->execute([$userId]);
    $row = $st->fetch();
    if (!$row) throw new RuntimeException("User $userId not found");

    $total = round($amount + $fee, 2);
    if ((float)$row['balance'] < $total) {
        throw new RuntimeException('Insufficient balance');
    }

    $newBalance = round((float)$row['balance'] - $total, 2);

    $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')
        ->execute([$newBalance, $userId]);

    $pdo->prepare(
        'INSERT INTO wallet_transactions
            (user_id, type, amount, fee, balance_after, ref_id, note)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$userId, $type, $amount, $fee, $newBalance, $refId, $note]);

    return $newBalance;
}

/**
 * User-to-user transfer.
 * Returns ['ok' => true, 'fee' => x, 'net' => y] or ['ok' => false, 'msg' => ...]
 */
function wallet_transfer(int $senderId, string $receiverPhone, float $amount): array {
    $minT = (float)cfg('min_transfer', '10');
    $maxT = (float)cfg('max_transfer', '50000');
    $feePct = (float)cfg('transfer_fee_pct', '2');

    if ($amount < $minT) return ['ok' => false, 'msg' => "Minimum transfer is $minT"];
    if ($amount > $maxT) return ['ok' => false, 'msg' => "Maximum transfer is $maxT"];

    $pdo = db();
    $st = $pdo->prepare('SELECT id, username FROM users WHERE phone = ? AND is_active = 1');
    $st->execute([trim($receiverPhone)]);
    $receiver = $st->fetch();
    if (!$receiver) return ['ok' => false, 'msg' => 'Recipient not found'];
    if ($receiver['id'] === $senderId) return ['ok' => false, 'msg' => 'Cannot transfer to yourself'];

    $fee = round($amount * $feePct / 100, 2);

    try {
        $pdo->beginTransaction();

        // Debit sender (amount + fee)
        wallet_debit($senderId, $amount, 'transfer_out', $fee, null,
            "Transfer to {$receiver['username']}");

        // Credit receiver (amount only — fee kept by platform)
        wallet_credit($receiver['id'], $amount, 'transfer_in', 0, null,
            "Transfer received");

        // Log transfer
        $pdo->prepare(
            'INSERT INTO transfers (sender_id, receiver_id, amount, fee)
             VALUES (?, ?, ?, ?)'
        )->execute([$senderId, $receiver['id'], $amount, $fee]);

        $transferId = (int)$pdo->lastInsertId();

        // Agent commission on transfer
        pay_agent_commission($senderId, 'transfer', $amount, $transferId);

        $pdo->commit();
        return ['ok' => true, 'fee' => $fee, 'net' => $amount];

    } catch (RuntimeException $e) {
        $pdo->rollBack();
        return ['ok' => false, 'msg' => $e->getMessage()];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('transfer_error: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'Transfer failed. Please try again.'];
    }
}

/**
 * Approve a pending deposit (called by admin/finance).
 */
function approve_deposit(int $depositId, int $adminId): array {
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM deposits WHERE id = ? AND status = "pending"');
    $st->execute([$depositId]);
    $dep = $st->fetch();
    if (!$dep) return ['ok' => false, 'msg' => 'Deposit not found or already processed'];

    try {
        $pdo->beginTransaction();

        wallet_credit(
            (int)$dep['user_id'], (float)$dep['amount'], 'deposit', 0, $depositId,
            "Deposit #{$depositId} approved"
        );

        $pdo->prepare(
            'UPDATE deposits SET status="approved", actioned_at=NOW(), actioned_by=? WHERE id=?'
        )->execute([$adminId, $depositId]);

        // Referral bonus on first deposit
        pay_referral_first_deposit((int)$dep['user_id'], (float)$dep['amount']);

        // Agent commission on deposit
        pay_agent_commission((int)$dep['user_id'], 'deposit', (float)$dep['amount'], $depositId);

        $pdo->commit();
        return ['ok' => true];

    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('approve_deposit: ' . $e->getMessage());
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * Approve a pending withdrawal (called by admin/finance).
 */
function approve_withdrawal(int $withdrawalId, int $adminId): array {
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM withdrawals WHERE id = ? AND status = "pending"');
    $st->execute([$withdrawalId]);
    $wd = $st->fetch();
    if (!$wd) return ['ok' => false, 'msg' => 'Not found or already processed'];

    try {
        $pdo->beginTransaction();

        $pdo->prepare(
            'UPDATE withdrawals SET status="approved", actioned_at=NOW(), actioned_by=? WHERE id=?'
        )->execute([$adminId, $withdrawalId]);

        // Agent commission on withdrawal
        pay_agent_commission((int)$wd['user_id'], 'withdrawal', (float)$wd['amount'], $withdrawalId);

        $pdo->commit();
        return ['ok' => true];

    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('approve_withdrawal: ' . $e->getMessage());
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

/**
 * Submit a withdrawal request (called by user).
 * Balance is deducted immediately and held.
 */
function request_withdrawal(int $userId, float $amount, string $method, string $accountDetail): array {
    $minW   = (float)cfg('min_withdrawal', '200');
    $maxW   = (float)cfg('max_withdrawal', '100000');
    $feePct = (float)cfg('withdrawal_fee_pct', '1.5');

    if ($amount < $minW) return ['ok' => false, 'msg' => "Minimum withdrawal is $minW"];
    if ($amount > $maxW) return ['ok' => false, 'msg' => "Maximum withdrawal is $maxW"];

    $fee = round($amount * $feePct / 100, 2);
    $net = round($amount - $fee, 2);

    try {
        $pdo = db();
        $pdo->beginTransaction();

        // Debit immediately so balance is locked
        wallet_debit($userId, $amount, 'withdrawal', 0, null, "Withdrawal request pending");

        $pdo->prepare(
            'INSERT INTO withdrawals
                (user_id, amount, fee, net_amount, method, account_detail)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $amount, $fee, $net, $method, $accountDetail]);

        $pdo->commit();
        return ['ok' => true, 'fee' => $fee, 'net' => $net];

    } catch (RuntimeException $e) {
        $pdo->rollBack();
        return ['ok' => false, 'msg' => $e->getMessage()];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('request_withdrawal: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'Request failed. Please try again.'];
    }
}

// ── Internal helpers ─────────────────────────────────────────────────────────

/**
 * Walk up the referral chain and pay agent commissions (max 2 levels).
 * Silently skips if no agents found or rate is 0.
 */
function pay_agent_commission(int $userId, string $sourceType, float $amount, int $sourceId): void {
    $pdo = db();
    $level = 1;
    $currentId = $userId;

    while ($level <= 2) {
        // Who referred this user?
        $st = $pdo->prepare('SELECT referred_by FROM users WHERE id = ?');
        $st->execute([$currentId]);
        $row = $st->fetch();
        if (!$row || !$row['referred_by']) break;

        $agentId = (int)$row['referred_by'];

        // Is the referrer an active agent?
        $st2 = $pdo->prepare('SELECT agent_level, is_active FROM users WHERE id = ?');
        $st2->execute([$agentId]);
        $agent = $st2->fetch();
        if (!$agent || !$agent['is_active'] || $agent['agent_level'] < 1) {
            $currentId = $agentId;
            $level++;
            continue;
        }

        $rateKey = "agent_l{$level}_{$sourceType}_pct";
        $rate    = (float)cfg($rateKey, '0');

        if ($rate > 0) {
            $commission = round($amount * $rate / 100, 2);
            wallet_credit($agentId, $commission, 'commission', 0, null,
                "L{$level} commission on {$sourceType} #{$sourceId}");

            $pdo->prepare(
                'INSERT INTO commissions
                    (agent_id, from_user_id, source_type, source_id, rate, amount)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$agentId, $userId, $sourceType, $sourceId, $rate, $commission]);
        }

        $currentId = $agentId;
        $level++;
    }
}

/**
 * Pay referral bonus to referrer on referee's FIRST approved deposit.
 */
function pay_referral_first_deposit(int $userId, float $depositAmount): void {
    $bonus = (float)cfg('referral_deposit_bonus', '0');
    if ($bonus <= 0) return;

    $pdo = db();

    // Only trigger once (check if referral_bonus already exists for this pair)
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM referral_bonuses
         WHERE referee_id = ? AND trigger_event = "first_deposit"'
    );
    $st->execute([$userId]);
    if ((int)$st->fetchColumn() > 0) return;

    $st2 = $pdo->prepare('SELECT referred_by FROM users WHERE id = ?');
    $st2->execute([$userId]);
    $row = $st2->fetch();
    if (!$row || !$row['referred_by']) return;

    $referrerId = (int)$row['referred_by'];

    wallet_credit($referrerId, $bonus, 'referral_bonus', 0, null,
        "Referral bonus for user #{$userId} first deposit");

    $pdo->prepare(
        'INSERT INTO referral_bonuses (referrer_id, referee_id, trigger_event, amount)
         VALUES (?, ?, "first_deposit", ?)'
    )->execute([$referrerId, $userId, $bonus]);
}
