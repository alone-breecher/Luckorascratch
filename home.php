<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'home';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Game Lobby — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>



<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>

  <main class="page-content">

    <!-- Balance hero -->
    <div class="wallet-hero">
      <div class="wallet-hero-label">Your Balance</div>
      <div class="wallet-hero-amount"><span>₹</span><span id="hero-bal">…</span></div>
      <div class="wallet-actions">
        <a href="/deposit.php"   class="btn btn-primary btn-sm">⬆ Deposit</a>
        <a href="/withdraw.php"  class="btn btn-surface btn-sm">⬇ Withdraw</a>
        <a href="/transfer.php"  class="btn btn-surface btn-sm">↗ Transfer</a>
      </div>
    </div>

    <!-- Live wins ticker -->
    <div class="ticker mb-4" id="ticker" style="display:none">
      <div class="ticker-label">🏆 Recent Wins</div>
      <div class="ticker-inner">
        <div class="ticker-track" id="ticker-track"></div>
      </div>
    </div>

    <!-- Stats row -->
    <div class="stat-row">
      <div class="stat-pill">
        <div class="stat-pill-label">Total Plays</div>
        <div class="stat-pill-value" id="s-plays">—</div>
      </div>
      <div class="stat-pill">
        <div class="stat-pill-label">Total Won</div>
        <div class="stat-pill-value text-accent" id="s-won">—</div>
      </div>
      <div class="stat-pill">
        <div class="stat-pill-label">Jackpots</div>
        <div class="stat-pill-value text-gold" id="s-jackpots">—</div>
      </div>
    </div>

    <!-- Games grid -->
    <div class="section-header">
      <div class="section-title"><span class="dot"></span> Available Games</div>
      <span class="badge badge-win">Live</span>
    </div>

    <div class="game-grid mb-4">

      <!-- SCRATCH CARD — live -->
      <a href="/scratch.php" class="game-tile">
        <div class="game-tile-thumb gold">
          <span class="game-tile-badge live">Live</span>
          🎴
        </div>
        <div class="game-tile-info">
          <div class="game-tile-name">Scratch Card</div>
          <div class="game-tile-desc">Win up to ₹2,000</div>
        </div>
      </a>

      <!-- Coming soon: Spin Wheel -->
      <div class="game-tile" style="opacity:.55;cursor:default;pointer-events:none">
        <div class="game-tile-thumb purple">
          <span class="game-tile-badge soon">Soon</span>
          🎡
        </div>
        <div class="game-tile-info">
          <div class="game-tile-name">Spin Wheel</div>
          <div class="game-tile-desc">Daily free spins</div>
        </div>
      </div>

      <!-- Coming soon: Dice -->
      <div class="game-tile" style="opacity:.55;cursor:default;pointer-events:none">
        <div class="game-tile-thumb blue">
          <span class="game-tile-badge soon">Soon</span>
          🎲
        </div>
        <div class="game-tile-info">
          <div class="game-tile-name">Lucky Dice</div>
          <div class="game-tile-desc">Predict & win</div>
        </div>
      </div>

      <!-- Coming soon: Cards -->
      <div class="game-tile" style="opacity:.55;cursor:default;pointer-events:none">
        <div class="game-tile-thumb green">
          <span class="game-tile-badge soon">Soon</span>
          🃏
        </div>
        <div class="game-tile-info">
          <div class="game-tile-name">Card Flip</div>
          <div class="game-tile-desc">50/50 double up</div>
        </div>
      </div>

    </div>

    <!-- How it works -->
    <div class="section-header mt-6">
      <div class="section-title"><span class="dot"></span> How It Works</div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:24px">
      <?php foreach([
        ['💳','Deposit Funds','Add money via UPI, Bank or USDT'],
        ['🎮','Play Games','Pick any live game from the lobby'],
        ['⚡','Instant Result','Fair server-side randomness'],
        ['💸','Withdraw Anytime','Cash out to your account within 24h'],
      ] as [$icon,$title,$desc]): ?>
      <div class="card"><div class="card-body" style="text-align:center">
        <div style="font-size:28px;margin-bottom:8px"><?= $icon ?></div>
        <div style="font-size:13px;font-weight:700;margin-bottom:4px"><?= $title ?></div>
        <div style="font-size:11px;color:var(--muted)"><?= $desc ?></div>
      </div></div>
      <?php endforeach; ?>
    </div>

  </main>
</div>

<div class="toast" id="toast"></div>

<script>
async function init() {
  const [wr, sr] = await Promise.all([
    fetch('/api/wallet_info.php'),
    fetch('/api/scratch_history.php').catch(()=>null),
  ]);
  const wd = await wr.json();
  if (wd.ok) {
    const b = fmt(wd.balance);
    document.getElementById('hero-bal').textContent = b;
    document.getElementById('nav-bal').textContent  = b;
  }
  if (sr) {
    const sd = await sr.json().catch(()=>null);
    if (sd?.ok) {
      document.getElementById('s-plays').textContent    = sd.stats.total_plays || '0';
      document.getElementById('s-won').textContent      = '₹' + fmt(sd.stats.total_won);
      document.getElementById('s-jackpots').textContent = sd.stats.jackpots || '0';
      // Ticker
      const wins = (sd.rows||[]).filter(r=>parseFloat(r.win_amount)>0);
      if (wins.length >= 2) {
        const items = wins.map(w=>`<div class="ticker-item"><span class="ti-name">@<?= htmlspecialchars($user['username']) ?></span> won <span class="ti-amt">₹${fmt(w.win_amount)}</span> on Scratch Card</div>`).join('');
        document.getElementById('ticker-track').innerHTML = items + items;
        document.getElementById('ticker').style.display = 'flex';
      }
    }
  }
}
const fmt = n => parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2});
init();
</script>
</body>
</html>
