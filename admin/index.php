<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel — WalletApp</title>
<style>
  :root {
    --bg:       #0f1117;
    --surface:  #1a1d27;
    --border:   #2a2d3e;
    --accent:   #4f8ef7;
    --green:    #22c55e;
    --red:      #ef4444;
    --amber:    #f59e0b;
    --text:     #e2e8f0;
    --muted:    #64748b;
    --radius:   10px;
    --font:     'DM Mono', 'Fira Code', monospace;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); color: var(--text); font-family: var(--font); font-size: 14px; display: flex; min-height: 100vh; }

  /* Sidebar */
  aside {
    width: 220px; background: var(--surface); border-right: 1px solid var(--border);
    display: flex; flex-direction: column; padding: 24px 0; position: fixed; height: 100vh;
  }
  .brand { font-size: 18px; font-weight: 700; color: var(--accent); padding: 0 20px 24px; letter-spacing: -0.5px; }
  nav a {
    display: flex; align-items: center; gap: 10px; padding: 11px 20px;
    color: var(--muted); text-decoration: none; transition: all .15s; font-size: 13px;
  }
  nav a:hover, nav a.active { color: var(--text); background: rgba(79,142,247,.08); border-left: 3px solid var(--accent); }
  .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); padding: 16px 20px 6px; }
  .badge { font-size: 10px; background: var(--accent); color: #fff; border-radius: 99px; padding: 1px 7px; margin-left: auto; }

  /* Main */
  main { margin-left: 220px; flex: 1; padding: 30px; }
  .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
  .topbar h1 { font-size: 20px; font-weight: 600; }
  .logout-btn { background: transparent; border: 1px solid var(--border); color: var(--muted);
    padding: 6px 14px; border-radius: var(--radius); cursor: pointer; font-family: var(--font); font-size: 12px; }
  .logout-btn:hover { border-color: var(--red); color: var(--red); }

  /* Stat cards */
  .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px,1fr)); gap: 16px; margin-bottom: 28px; }
  .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; }
  .stat-card .label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px; }
  .stat-card .value { font-size: 26px; font-weight: 700; }
  .stat-card .value.green { color: var(--green); }
  .stat-card .value.amber { color: var(--amber); }
  .stat-card .value.blue  { color: var(--accent); }

  /* Panel sections */
  .section { display: none; }
  .section.active { display: block; }

  /* Tables */
  .table-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 24px; }
  table { width: 100%; border-collapse: collapse; }
  thead th { background: rgba(79,142,247,.08); color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .5px; padding: 12px 16px; text-align: left; }
  tbody td { padding: 11px 16px; border-top: 1px solid var(--border); font-size: 13px; }
  tbody tr:hover { background: rgba(255,255,255,.02); }

  /* Badges */
  .status { font-size: 11px; padding: 2px 9px; border-radius: 99px; font-weight: 600; text-transform: uppercase; }
  .status.pending  { background: rgba(245,158,11,.15); color: var(--amber); }
  .status.approved { background: rgba(34,197,94,.15);  color: var(--green); }
  .status.rejected { background: rgba(239,68,68,.15);  color: var(--red);   }

  /* Buttons */
  .btn { padding: 6px 14px; border-radius: 6px; border: none; cursor: pointer; font-family: var(--font); font-size: 12px; font-weight: 600; transition: opacity .15s; }
  .btn:hover { opacity: .85; }
  .btn-green  { background: var(--green);  color: #fff; }
  .btn-red    { background: var(--red);    color: #fff; }
  .btn-accent { background: var(--accent); color: #fff; }
  .btn-ghost  { background: transparent; border: 1px solid var(--border); color: var(--muted); }
  .btn-sm { padding: 4px 10px; font-size: 11px; }

  /* Forms */
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .form-group { display: flex; flex-direction: column; gap: 6px; }
  .form-group label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; }
  .form-group input, .form-group select {
    background: var(--bg); border: 1px solid var(--border); color: var(--text);
    padding: 9px 12px; border-radius: 6px; font-family: var(--font); font-size: 13px;
  }
  .form-group input:focus, .form-group select:focus { outline: none; border-color: var(--accent); }
  .form-actions { margin-top: 16px; display: flex; gap: 10px; }
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 20px; }
  .card h3 { font-size: 14px; margin-bottom: 18px; color: var(--accent); }
  .toast { position: fixed; bottom: 24px; right: 24px; background: var(--surface); border: 1px solid var(--border);
    padding: 12px 20px; border-radius: var(--radius); font-size: 13px; z-index: 999;
    transform: translateY(80px); opacity: 0; transition: all .3s; }
  .toast.show { transform: translateY(0); opacity: 1; }
  .toast.ok  { border-color: var(--green); color: var(--green); }
  .toast.err { border-color: var(--red);   color: var(--red);   }
  .search-bar { display: flex; gap: 10px; margin-bottom: 16px; }
  .search-bar input { flex: 1; }
</style>
</head>
<body>

<aside>
  <div class="brand">⬡ WalletAdmin</div>
  <div class="nav-label">Overview</div>
  <nav>
    <a href="#" class="active" data-section="dashboard">📊 Dashboard</a>
  </nav>
  <div class="nav-label">Finance</div>
  <nav>
    <a href="#" data-section="deposits">⬆ Deposits <span class="badge" id="dep-count">0</span></a>
    <a href="#" data-section="withdrawals">⬇ Withdrawals <span class="badge" id="wd-count">0</span></a>
    <a href="#" data-section="transfers">↔ Transfers</a>
  </nav>
  <div class="nav-label">Management</div>
  <nav>
    <a href="#" data-section="users">👤 Users</a>
    <a href="#" data-section="commissions">💸 Commissions</a>
    <a href="#" data-section="config">⚙ Config</a>
  </nav>
  <div class="nav-label">Modules</div>
  <nav>
    <a href="#" data-section="scratch">🎴 Scratch Card</a>
  </nav>
</aside>

<main>
  <div class="topbar">
    <h1 id="section-title">Dashboard</h1>
    <button class="logout-btn" onclick="logout()">Logout</button>
  </div>

  <!-- DASHBOARD -->
  <div class="section active" id="sec-dashboard">
    <div class="stats">
      <div class="stat-card"><div class="label">Total Users</div><div class="value blue" id="s-users">—</div></div>
      <div class="stat-card"><div class="label">Total Balance (all)</div><div class="value green" id="s-balance">—</div></div>
      <div class="stat-card"><div class="label">Pending Deposits</div><div class="value amber" id="s-pend-dep">—</div></div>
      <div class="stat-card"><div class="label">Pending Withdrawals</div><div class="value amber" id="s-pend-wd">—</div></div>
      <div class="stat-card"><div class="label">Today Transfers</div><div class="value blue" id="s-transfers">—</div></div>
      <div class="stat-card"><div class="label">Total Commissions Paid</div><div class="value green" id="s-comm">—</div></div>
    </div>
  </div>

  <!-- DEPOSITS -->
  <div class="section" id="sec-deposits">
    <div class="table-wrap">
      <table id="dep-table">
        <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Ref</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- WITHDRAWALS -->
  <div class="section" id="sec-withdrawals">
    <div class="table-wrap">
      <table id="wd-table">
        <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- TRANSFERS -->
  <div class="section" id="sec-transfers">
    <div class="table-wrap">
      <table id="tx-table">
        <thead><tr><th>ID</th><th>Sender</th><th>Receiver</th><th>Amount</th><th>Fee</th><th>Time</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- USERS -->
  <div class="section" id="sec-users">
    <div class="search-bar">
      <input type="text" id="user-search" placeholder="Search username or phone…">
      <button class="btn btn-accent" onclick="searchUsers()">Search</button>
    </div>
    <div class="table-wrap">
      <table id="users-table">
        <thead><tr><th>ID</th><th>Username</th><th>Phone</th><th>Balance</th><th>Agent Lvl</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>

    <div class="card" id="user-action-panel" style="display:none">
      <h3>User Action — <span id="action-username"></span></h3>
      <div class="form-grid">
        <div class="form-group">
          <label>Credit Amount</label>
          <input type="number" id="credit-amt" placeholder="0.00" min="0.01">
        </div>
        <div class="form-group">
          <label>Debit Amount</label>
          <input type="number" id="debit-amt" placeholder="0.00" min="0.01">
        </div>
        <div class="form-group">
          <label>Credit Note</label>
          <input type="text" id="credit-note" placeholder="Reason">
        </div>
        <div class="form-group">
          <label>Agent Level (0/1/2)</label>
          <select id="agent-level"><option value="0">0 - Regular User</option><option value="1">1 - Agent</option><option value="2">2 - Super Agent</option></select>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-green" onclick="manualCredit()">Credit</button>
        <button class="btn btn-red"   onclick="manualDebit()">Debit</button>
        <button class="btn btn-accent" onclick="setAgentLevel()">Set Agent Level</button>
        <button class="btn btn-ghost"  onclick="toggleUser()">Toggle Active</button>
      </div>
    </div>
  </div>

  <!-- COMMISSIONS -->
  <div class="section" id="sec-commissions">
    <div class="table-wrap">
      <table id="comm-table">
        <thead><tr><th>ID</th><th>Agent</th><th>From User</th><th>Type</th><th>Rate%</th><th>Amount</th><th>Time</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- CONFIG -->
  <div class="section" id="sec-config">
    <div class="card">
      <h3>Fee Settings</h3>
      <div class="form-grid" id="config-grid"></div>
      <div class="form-actions">
        <button class="btn btn-accent" onclick="saveConfig()">Save All Changes</button>
      </div>
    </div>
  </div>

  <!-- SCRATCH CARD MODULE -->
  <div class="section" id="sec-scratch">

    <!-- Summary stats row -->
    <div class="stats" style="margin-bottom:20px" id="scratch-stats">
      <div class="stat-card"><div class="label">Total Plays</div><div class="value blue" id="sc-plays">—</div></div>
      <div class="stat-card"><div class="label">Total Revenue</div><div class="value green" id="sc-rev">—</div></div>
      <div class="stat-card"><div class="label">Total Paid Out</div><div class="value amber" id="sc-paid">—</div></div>
      <div class="stat-card"><div class="label">Net Profit</div><div class="value green" id="sc-profit">—</div></div>
      <div class="stat-card"><div class="label">Total Jackpots</div><div class="value" id="sc-jackpots" style="color:#f59e0b">—</div></div>
    </div>

    <!-- Config card — probabilities and reward ranges only, no outcome control -->
    <div class="card" style="margin-bottom:20px">
      <h3>🎴 Scratch Card Settings</h3>
      <p style="font-size:12px;color:var(--muted);margin-bottom:16px">
        Configure probability percentages and reward ranges. Individual game outcomes are generated by server-side CSPRNG and cannot be controlled here.
        Percentages must sum to 100.
      </p>
      <div class="form-grid">
        <div class="form-group"><label>Game Enabled (1/0)</label><input type="text" data-skey="scratch_enabled" value="1"></div>
        <div class="form-group"><label>Cost Per Play (₹)</label><input type="text" data-skey="scratch_cost" value="10"></div>
        <div class="form-group"><label>Daily Play Limit Per User</label><input type="text" data-skey="scratch_daily_limit" value="10"></div>
        <div class="form-group"></div>

        <div class="form-group"><label>Lose % (no reward)</label><input type="text" data-skey="scratch_lose_pct" value="60"></div>
        <div class="form-group"><label>Small Win %</label><input type="text" data-skey="scratch_small_win_pct" value="30"></div>
        <div class="form-group"><label>Medium Win %</label><input type="text" data-skey="scratch_medium_win_pct" value="9"></div>
        <div class="form-group"><label>Jackpot %</label><input type="text" data-skey="scratch_jackpot_pct" value="1"></div>

        <div class="form-group"><label>Small Win Min (₹)</label><input type="text" data-skey="scratch_small_win_min" value="15"></div>
        <div class="form-group"><label>Small Win Max (₹)</label><input type="text" data-skey="scratch_small_win_max" value="30"></div>
        <div class="form-group"><label>Medium Win Min (₹)</label><input type="text" data-skey="scratch_medium_win_min" value="50"></div>
        <div class="form-group"><label>Medium Win Max (₹)</label><input type="text" data-skey="scratch_medium_win_max" value="150"></div>

        <div class="form-group"><label>Jackpot Min (₹)</label><input type="text" data-skey="scratch_jackpot_min" value="500"></div>
        <div class="form-group"><label>Jackpot Max (₹)</label><input type="text" data-skey="scratch_jackpot_max" value="2000"></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-accent" onclick="saveScratchConfig()">Save Scratch Settings</button>
      </div>
    </div>

    <!-- Filter row -->
    <div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap">
      <select id="sc-filter" style="background:var(--surface);border:1px solid var(--border);color:var(--text);padding:7px 12px;border-radius:8px;font-family:inherit;font-size:13px" onchange="loadScratch()">
        <option value="all">All Results</option>
        <option value="jackpot">Jackpots Only</option>
        <option value="medium_win">Medium Wins</option>
        <option value="small_win">Small Wins</option>
        <option value="lose">Losses</option>
      </select>
      <button class="btn btn-ghost" onclick="loadScratch()">Refresh</button>
    </div>

    <!-- History table -->
    <div class="table-wrap">
      <table id="scratch-table">
        <thead>
          <tr><th>ID</th><th>User</th><th>Result</th><th>Cost</th><th>Won</th><th>Net</th><th>Time</th></tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

</main>

<div class="toast" id="toast"></div>

<script>
const API = '/admin/api';
let selectedUserId = null;

// ── Navigation ────────────────────────────────────────────────────────────────
document.querySelectorAll('nav a[data-section]').forEach(a => {
  a.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('nav a').forEach(x => x.classList.remove('active'));
    a.classList.add('active');
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    const sec = a.dataset.section;
    document.getElementById('sec-' + sec).classList.add('active');
    document.getElementById('section-title').textContent = a.textContent.trim();
    loadSection(sec);
  });
});

function loadSection(sec) {
  if (sec === 'dashboard')   loadDashboard();
  if (sec === 'deposits')    loadDeposits();
  if (sec === 'withdrawals') loadWithdrawals();
  if (sec === 'transfers')   loadTransfers();
  if (sec === 'commissions') loadCommissions();
  if (sec === 'config')      loadConfig();
  if (sec === 'scratch')     loadScratch();
}

// ── Fetch wrapper ─────────────────────────────────────────────────────────────
async function api(endpoint, body) {
  const r = await fetch(API + endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
  return r.json();
}
async function apiGet(endpoint) {
  const r = await fetch(API + endpoint);
  return r.json();
}

// ── Toast ─────────────────────────────────────────────────────────────────────
function toast(msg, ok = true) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = 'toast show ' + (ok ? 'ok' : 'err');
  setTimeout(() => el.className = 'toast', 3000);
}

// ── Dashboard ─────────────────────────────────────────────────────────────────
async function loadDashboard() {
  const d = await apiGet('/stats.php');
  if (!d.ok) return;
  document.getElementById('s-users').textContent    = d.total_users;
  document.getElementById('s-balance').textContent  = '₹' + fmt(d.total_balance);
  document.getElementById('s-pend-dep').textContent = d.pending_deposits;
  document.getElementById('s-pend-wd').textContent  = d.pending_withdrawals;
  document.getElementById('s-transfers').textContent= d.today_transfers;
  document.getElementById('s-comm').textContent     = '₹' + fmt(d.total_commissions);
  document.getElementById('dep-count').textContent  = d.pending_deposits;
  document.getElementById('wd-count').textContent   = d.pending_withdrawals;
}

// ── Deposits ──────────────────────────────────────────────────────────────────
async function loadDeposits() {
  const d = await apiGet('/list.php?type=deposits');
  const tb = document.querySelector('#dep-table tbody');
  tb.innerHTML = d.rows.map(r => `
    <tr>
      <td>${r.id}</td>
      <td>${r.username}<br><small style="color:var(--muted)">${r.phone}</small></td>
      <td>₹${fmt(r.amount)}</td>
      <td>${r.method}</td>
      <td style="font-size:11px;max-width:120px;overflow:hidden">${r.txn_reference}</td>
      <td><span class="status ${r.status}">${r.status}</span></td>
      <td style="color:var(--muted);font-size:11px">${r.requested_at}</td>
      <td>
        ${r.status === 'pending' ? `
          <button class="btn btn-green btn-sm" onclick="action('deposit',${r.id},'approve')">✓</button>
          <button class="btn btn-red   btn-sm" onclick="action('deposit',${r.id},'reject')">✗</button>
        ` : '—'}
      </td>
    </tr>`).join('');
}

// ── Withdrawals ───────────────────────────────────────────────────────────────
async function loadWithdrawals() {
  const d = await apiGet('/list.php?type=withdrawals');
  const tb = document.querySelector('#wd-table tbody');
  tb.innerHTML = d.rows.map(r => `
    <tr>
      <td>${r.id}</td>
      <td>${r.username}<br><small style="color:var(--muted)">${r.phone}</small></td>
      <td>₹${fmt(r.amount)}</td>
      <td>₹${fmt(r.fee)}</td>
      <td>₹${fmt(r.net_amount)}</td>
      <td>${r.method}</td>
      <td><span class="status ${r.status}">${r.status}</span></td>
      <td style="color:var(--muted);font-size:11px">${r.requested_at}</td>
      <td>
        ${r.status === 'pending' ? `
          <button class="btn btn-green btn-sm" onclick="action('withdrawal',${r.id},'approve')">✓</button>
          <button class="btn btn-red   btn-sm" onclick="action('withdrawal',${r.id},'reject')">✗</button>
        ` : '—'}
      </td>
    </tr>`).join('');
}

async function action(type, id, act) {
  const note = act === 'reject' ? (prompt('Rejection reason (optional):') || '') : '';
  const d = await api('/action.php', { type, id, action: act, note });
  toast(d.ok ? `${act} successful` : d.msg, d.ok);
  if (d.ok) { loadDeposits(); loadWithdrawals(); loadDashboard(); }
}

// ── Transfers ─────────────────────────────────────────────────────────────────
async function loadTransfers() {
  const d = await apiGet('/list.php?type=transfers');
  const tb = document.querySelector('#tx-table tbody');
  tb.innerHTML = d.rows.map(r => `
    <tr>
      <td>${r.id}</td>
      <td>${r.sender}</td>
      <td>${r.receiver}</td>
      <td>₹${fmt(r.amount)}</td>
      <td>₹${fmt(r.fee)}</td>
      <td style="color:var(--muted);font-size:11px">${r.created_at}</td>
    </tr>`).join('');
}

// ── Users ─────────────────────────────────────────────────────────────────────
async function searchUsers() {
  const q = document.getElementById('user-search').value;
  const d = await api('/users.php', { action: 'search', q });
  const tb = document.querySelector('#users-table tbody');
  tb.innerHTML = d.users.map(u => `
    <tr>
      <td>${u.id}</td>
      <td>${u.username}</td>
      <td>${u.phone}</td>
      <td>₹${fmt(u.balance)}</td>
      <td>${['User','Agent','Super Agent'][u.agent_level]}</td>
      <td><span class="status ${u.is_active ? 'approved' : 'rejected'}">${u.is_active ? 'Active' : 'Banned'}</span></td>
      <td><button class="btn btn-accent btn-sm" onclick="selectUser(${u.id},'${u.username}',${u.agent_level})">Manage</button></td>
    </tr>`).join('');
}

function selectUser(id, name, level) {
  selectedUserId = id;
  document.getElementById('action-username').textContent = name;
  document.getElementById('agent-level').value = level;
  document.getElementById('user-action-panel').style.display = 'block';
}

async function manualCredit() {
  const amount = document.getElementById('credit-amt').value;
  const note   = document.getElementById('credit-note').value || 'Admin credit';
  const d = await api('/users.php', { action: 'manual_credit', user_id: selectedUserId, amount: +amount, note });
  toast(d.ok ? 'Credited ₹' + amount : d.msg, d.ok);
}
async function manualDebit() {
  const amount = document.getElementById('debit-amt').value;
  const d = await api('/users.php', { action: 'manual_debit', user_id: selectedUserId, amount: +amount });
  toast(d.ok ? 'Debited ₹' + amount : d.msg, d.ok);
}
async function setAgentLevel() {
  const level = document.getElementById('agent-level').value;
  const d = await api('/users.php', { action: 'set_agent_level', user_id: selectedUserId, level: +level });
  toast(d.ok ? 'Agent level updated' : d.msg, d.ok);
  if (d.ok) searchUsers();
}
async function toggleUser() {
  const d = await api('/users.php', { action: 'toggle_active', user_id: selectedUserId });
  toast(d.ok ? 'User status toggled' : d.msg, d.ok);
  if (d.ok) searchUsers();
}

// ── Commissions ───────────────────────────────────────────────────────────────
async function loadCommissions() {
  const d = await apiGet('/list.php?type=commissions');
  const tb = document.querySelector('#comm-table tbody');
  tb.innerHTML = d.rows.map(r => `
    <tr>
      <td>${r.id}</td>
      <td>${r.agent}</td>
      <td>${r.from_user}</td>
      <td>${r.source_type}</td>
      <td>${r.rate}%</td>
      <td style="color:var(--green)">₹${fmt(r.amount)}</td>
      <td style="color:var(--muted);font-size:11px">${r.created_at}</td>
    </tr>`).join('');
}

// ── Config ────────────────────────────────────────────────────────────────────
const CFG_LABELS = {
  transfer_fee_pct:       'Transfer Fee %',
  withdrawal_fee_pct:     'Withdrawal Fee %',
  min_deposit:            'Min Deposit',
  max_deposit:            'Max Deposit',
  min_withdrawal:         'Min Withdrawal',
  max_withdrawal:         'Max Withdrawal',
  min_transfer:           'Min Transfer',
  max_transfer:           'Max Transfer',
  referral_reg_bonus:     'Referral Reg Bonus',
  referral_deposit_bonus: 'Referral 1st Dep Bonus',
  agent_l1_deposit_pct:   'Agent L1 Deposit %',
  agent_l2_deposit_pct:   'Agent L2 Deposit %',
  agent_l1_withdraw_pct:  'Agent L1 Withdrawal %',
  agent_l2_withdraw_pct:  'Agent L2 Withdrawal %',
  agent_l1_transfer_pct:  'Agent L1 Transfer %',
  agent_l2_transfer_pct:  'Agent L2 Transfer %',
  site_name:              'Site Name',
  maintenance_mode:       'Maintenance Mode (0/1)',
};

async function loadConfig() {
  const d = await apiGet('/list.php?type=config');
  const grid = document.getElementById('config-grid');
  grid.innerHTML = d.rows.map(r => `
    <div class="form-group">
      <label>${CFG_LABELS[r.cfg_key] || r.cfg_key}</label>
      <input type="text" data-key="${r.cfg_key}" value="${r.cfg_value}">
    </div>`).join('');
}

async function saveConfig() {
  const updates = {};
  document.querySelectorAll('#config-grid input[data-key]').forEach(el => {
    updates[el.dataset.key] = el.value;
  });
  const d = await api('/config.php', { updates });
  toast(d.errors?.length ? 'Saved with errors: ' + d.errors.join(', ') : 'Config saved', d.ok);
}

// ── Logout ────────────────────────────────────────────────────────────────────
async function logout() {
  await fetch('/admin/api/logout.php', { method: 'POST' });
  location.href = '/admin/login.php';
}

// ── Utils ─────────────────────────────────────────────────────────────────────
const fmt = n => parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });

// ── Scratch Card Module ───────────────────────────────────────────────────────
async function loadScratch() {
  const filter = document.getElementById('sc-filter')?.value || 'all';
  const d = await apiGet('/scratch_list.php?result=' + filter);
  if (!d.ok) return;

  // Summary stats
  const s = d.summary;
  document.getElementById('sc-plays').textContent   = s.total_plays;
  document.getElementById('sc-rev').textContent     = '₹' + fmt(s.total_revenue);
  document.getElementById('sc-paid').textContent    = '₹' + fmt(s.total_paid_out);
  document.getElementById('sc-profit').textContent  = '₹' + fmt(s.net_profit);
  document.getElementById('sc-jackpots').textContent= s.jackpots;

  // Load current config values into form
  const cr = await apiGet('/list.php?type=config');
  if (cr.ok) {
    const map = {};
    cr.rows.forEach(r => map[r.cfg_key] = r.cfg_value);
    document.querySelectorAll('#sec-scratch input[data-skey]').forEach(el => {
      if (map[el.dataset.skey] !== undefined) el.value = map[el.dataset.skey];
    });
  }

  // History table
  const labels = { lose:'No Win', small_win:'Small Win', medium_win:'Medium Win', jackpot:'Jackpot' };
  const colors = { lose:'color:var(--muted)', small_win:'color:var(--green)', medium_win:'color:#a78bfa', jackpot:'color:#f59e0b' };
  const tb = document.querySelector('#scratch-table tbody');
  if (!d.rows.length) {
    tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:20px;color:var(--muted)">No records found.</td></tr>';
    return;
  }
  tb.innerHTML = d.rows.map(r => {
    const net = parseFloat(r.win_amount) - parseFloat(r.bet_amount);
    const netColor = net >= 0 ? 'color:var(--green)' : 'color:var(--red)';
    return `<tr>
      <td style="color:var(--muted)">${r.id}</td>
      <td>${r.username}<br><small style="color:var(--muted)">${r.phone}</small></td>
      <td style="${colors[r.result]||''};font-weight:600;font-size:11px;text-transform:uppercase">${labels[r.result]||r.result}</td>
      <td style="color:var(--muted)">₹${fmt(r.bet_amount)}</td>
      <td>${parseFloat(r.win_amount)>0?'<span style="color:var(--green)">₹'+fmt(r.win_amount)+'</span>':'—'}</td>
      <td style="${netColor}">${net>=0?'+':''}₹${fmt(net)}</td>
      <td style="color:var(--muted);font-size:11px">${r.created_at.slice(0,16)}</td>
    </tr>`;
  }).join('');
}

async function saveScratchConfig() {
  const updates = {};
  document.querySelectorAll('#sec-scratch input[data-skey]').forEach(el => {
    updates[el.dataset.skey] = el.value;
  });

  // Validate probabilities sum to 100
  const lose   = parseFloat(updates.scratch_lose_pct   || 0);
  const small  = parseFloat(updates.scratch_small_win_pct  || 0);
  const medium = parseFloat(updates.scratch_medium_win_pct || 0);
  const jack   = parseFloat(updates.scratch_jackpot_pct || 0);
  const total  = Math.round((lose + small + medium + jack) * 100) / 100;
  if (total !== 100) {
    toast(`Probabilities must sum to 100 (currently ${total})`, false);
    return;
  }

  const d = await api('/config.php', { updates });
  toast(d.errors?.length ? 'Saved with errors: ' + d.errors.join(', ') : 'Scratch settings saved!', d.ok);
}

// Init
loadDashboard();
</script>
</body>
</html>
