<?php
/** Desktop sidebar — include INSIDE .app-shell, before .page-content.
 *  Hidden on mobile via CSS (display:none below 900px).
 */
if (!isset($active_page)) $active_page = '';
?>
<nav class="sidebar">
  <div class="sidebar-section">
    <div class="sidebar-label">Games</div>
    <a href="/home.php"    class="sidebar-link <?= $active_page==='home'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
      Game Lobby
    </a>
    <a href="/scratch.php" class="sidebar-link <?= $active_page==='scratch'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 9h6M9 12h6M9 15h4"/></svg>
      Scratch Card
      <span class="sidebar-badge">LIVE</span>
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-label">Wallet</div>
    <a href="/dashboard.php" class="sidebar-link <?= $active_page==='wallet'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
      Overview
    </a>
    <a href="/deposit.php"   class="sidebar-link <?= $active_page==='deposit'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
      Deposit
    </a>
    <a href="/withdraw.php"  class="sidebar-link <?= $active_page==='withdraw'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
      Withdraw
    </a>
    <a href="/transfer.php"  class="sidebar-link <?= $active_page==='transfer'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      Transfer
    </a>
    <a href="/history.php"   class="sidebar-link <?= $active_page==='history'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      History
    </a>
  </div>

  <div class="sidebar-section" style="margin-top:auto;padding:16px">
    <a href="/api/logout.php" style="font-size:12px;color:var(--muted);text-decoration:none;display:flex;align-items:center;gap:6px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
      Log out
    </a>
  </div>
</nav>
