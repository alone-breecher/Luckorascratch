<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/wallet.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json');

$user = auth_user();
if (!$user) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Please log in to play.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Method not allowed.']); exit; }

rate_limit('scratch', (string)$user['id'], 30, 3600);

$pdo = db();

// Guard: table must exist (catches missing migration)
try { $pdo->query('SELECT 1 FROM scratch_games LIMIT 1'); }
catch (Throwable $e) {
    error_log('scratch_play: scratch_games table missing - run scratch_module.sql');
    echo json_encode(['ok'=>false,'msg'=>'Game not configured. Contact support.']); exit;
}

$enabled   = cfg('scratch_enabled','1');
$cost      = max(1.0, (float)cfg('scratch_cost','10'));
$losePct   = (float)cfg('scratch_lose_pct','60');
$smallPct  = (float)cfg('scratch_small_win_pct','30');
$medPct    = (float)cfg('scratch_medium_win_pct','9');
$jackPct   = max(0, 100 - $losePct - $smallPct - $medPct);
$sMin=(float)cfg('scratch_small_win_min','15');  $sMax=(float)cfg('scratch_small_win_max','30');
$mMin=(float)cfg('scratch_medium_win_min','50'); $mMax=(float)cfg('scratch_medium_win_max','150');
$jMin=(float)cfg('scratch_jackpot_min','500');   $jMax=(float)cfg('scratch_jackpot_max','2000');
$daily=(int)cfg('scratch_daily_limit','10');

if ($enabled !== '1') { echo json_encode(['ok'=>false,'msg'=>'Scratch card game is currently disabled.']); exit; }

if ($daily > 0) {
    $st=$pdo->prepare('SELECT COUNT(*) FROM scratch_games WHERE user_id=? AND DATE(created_at)=CURDATE()');
    $st->execute([(int)$user['id']]);
    if ((int)$st->fetchColumn() >= $daily) { echo json_encode(['ok'=>false,'msg'=>"Daily limit of {$daily} plays reached. Try tomorrow!"]); exit; }
}

// CSPRNG outcome — no admin influence possible
$roll = random_int(0,9999)/100.0;
if      ($roll < $losePct)              { $result='lose';       $win=0.0; }
elseif  ($roll < $losePct+$smallPct)    { $result='small_win';  $win=rr($sMin,$sMax); }
elseif  ($roll < $losePct+$smallPct+$medPct) { $result='medium_win'; $win=rr($mMin,$mMax); }
else                                    { $result='jackpot';    $win=rr($jMin,$jMax); }

try {
    $pdo->beginTransaction();
    wallet_debit((int)$user['id'], $cost, 'transfer_out', 0.0, null, 'Scratch card play');
    if ($win > 0) wallet_credit((int)$user['id'], $win, 'transfer_in', 0.0, null, "Scratch win ({$result})");
    $pdo->prepare('INSERT INTO scratch_games (user_id,bet_amount,win_amount,result) VALUES (?,?,?,?)')->execute([(int)$user['id'],$cost,$win,$result]);
    $pdo->commit();
} catch (RuntimeException $e) {
    $pdo->rollBack(); echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]); exit;
} catch (Throwable $e) {
    $pdo->rollBack(); error_log('scratch_play: '.$e->getMessage()); echo json_encode(['ok'=>false,'msg'=>'Something went wrong. Please try again.']); exit;
}

$bs=$pdo->prepare('SELECT balance FROM users WHERE id=?'); $bs->execute([(int)$user['id']]);
$nb=(float)$bs->fetchColumn();

$L=['lose'=>['title'=>'Better luck!','emoji'=>'😔'],'small_win'=>['title'=>'Small Win!','emoji'=>'🎉'],'medium_win'=>['title'=>'Nice Win!','emoji'=>'🏆'],'jackpot'=>['title'=>'JACKPOT!','emoji'=>'💰']];
echo json_encode(['ok'=>true,'result'=>$result,'win_amount'=>$win,'cost'=>$cost,'net'=>round($win-$cost,2),'new_balance'=>$nb,'title'=>$L[$result]['title'],'emoji'=>$L[$result]['emoji']]);

function rr(float $a,float $b):float{ if($a>=$b)return round($a,2); return round(random_int((int)($a*100),(int)($b*100))/100,2); }
