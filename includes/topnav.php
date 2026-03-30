<?php
/** Top navigation bar + mobile bottom tabs.
 *  Include ONCE at the top of every page, before .app-shell.
 *  Requires: $user (array), $active_page (string)
 */
if (!isset($active_page)) $active_page = '';
$initial = strtoupper(substr($user['username'], 0, 1));
?>
<nav class="top-nav">
  <a href="/home.php" class="nav-logo">🎮<span>GameWallet</span></a>

  <div class="nav-center">
    <a href="/home.php"      <?= $active_page==='home'    ?'class="active"':'' ?>>🎮 Games</a>
    <a href="/dashboard.php" <?= $active_page==='wallet'  ?'class="active"':'' ?>>💳 Wallet</a>
    <a href="/history.php"   <?= $active_page==='history' ?'class="active"':'' ?>>📋 History</a>
    <a href="/scratch.php"   <?= $active_page==='scratch' ?'class="active"':'' ?>>🎴 Scratch</a>
  </div>

  <div class="nav-right">
    <div class="nav-bal"><span id="nav-bal">…</span></div>
    <div class="nav-avatar" title="<?= htmlspecialchars($user['username']) ?>"><?= $initial ?></div>
    <a href="/api/logout.php" style="color:var(--muted);font-size:12px;text-decoration:none;padding:6px 10px;border:1px solid var(--border);border-radius:6px;white-space:nowrap">Log out</a>
  </div>
</nav>

<div class="bottom-tabs">
  <a href="/home.php"      class="tab-item <?= $active_page==='home'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
    Games
  </a>
  <a href="/dashboard.php" class="tab-item <?= $active_page==='wallet'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
    Wallet
  </a>
  <a href="/scratch.php"   class="tab-item <?= $active_page==='scratch'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 9h6M9 12h6M9 15h4"/></svg>
    Scratch
  </a>
  <a href="/history.php"   class="tab-item <?= $active_page==='history'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    History
  </a>
  <a href="/deposit.php"   class="tab-item <?= $active_page==='deposit'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    Deposit
  </a>
</div>
