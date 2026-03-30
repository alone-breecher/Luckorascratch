<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'withdraw';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Withdraw — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>

<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="page-content">

    <div class="page-hero">
      <h1>⬇ Withdraw</h1>
      <p>Funds are held immediately and released within 24 hours.</p>
    </div>

    <div style="max-width:480px">
      <div class="card" style="margin-bottom:16px">
        <div class="card-body">

          <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:16px;margin-bottom:16px;border-bottom:1px solid var(--border)">
            <div>
              <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:3px">Available Balance</div>
              <div style="font-size:26px;font-weight:800;color:var(--accent)">₹<span id="bal-display">…</span></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Amount (₹)</label>
            <input class="form-input" type="number" id="w-amount" placeholder="0.00" min="200" step="0.01" oninput="calcFee()">
          </div>

          <div class="form-group">
            <label class="form-label">Withdrawal Method</label>
            <select class="form-input form-select" id="w-method" onchange="renderFields()">
              <option value="UPI">UPI</option>
              <option value="BANK">Bank Transfer</option>
              <option value="USDT">USDT (TRC20)</option>
            </select>
          </div>

          <div id="w-fields" style="margin-bottom:4px"></div>

          <div id="fee-box" style="background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:12px;color:var(--muted);margin-bottom:16px;display:none;line-height:2">
            Withdrawal: <strong id="fb-amt" style="color:var(--text)"></strong><br>
            Fee (<span id="fb-pct">1.5</span>%): <strong id="fb-fee" style="color:var(--text)"></strong><br>
            You receive: <strong id="fb-net" style="color:var(--accent)"></strong>
          </div>

          <button class="btn btn-primary btn-full btn-lg" onclick="doWithdraw()">Request Withdrawal</button>
          <div id="w-msg" style="margin-top:12px;font-size:13px;text-align:center"></div>
        </div>
      </div>
    </div>

  </main>
</div>
<div class="toast" id="toast"></div>
<script>
let feePct = 1.5;

async function init() {
  const [wr, cr] = await Promise.all([
    fetch('/api/wallet_info.php'),
    fetch('/api/config_public.php'),
  ]);
  const [wd, cd] = await Promise.all([wr.json(), cr.json()]);
  if (wd.ok) {
    document.getElementById('bal-display').textContent = fmt(wd.balance);
    document.getElementById('nav-bal').textContent = fmt(wd.balance);
    document.getElementById('w-amount').max = wd.balance;
  }
  if (cd.ok) {
    feePct = parseFloat(cd.withdrawal_fee_pct || 1.5);
    document.getElementById('fb-pct').textContent = feePct;
    document.getElementById('w-amount').min = cd.min_withdrawal || 200;
  }
  renderFields();
}

function renderFields() {
  const m = document.getElementById('w-method').value;
  const T = {
    UPI:  `<div class="form-group"><label class="form-label">Your UPI ID</label><input class="form-input" id="wf-1" placeholder="yourname@upi"></div>`,
    BANK: `<div class="form-group"><label class="form-label">Account Number</label><input class="form-input" id="wf-1" placeholder="000123456789"></div>
           <div class="form-group"><label class="form-label">IFSC Code</label><input class="form-input" id="wf-2" placeholder="SBIN0001234"></div>
           <div class="form-group"><label class="form-label">Account Holder Name</label><input class="form-input" id="wf-3" placeholder="Full name"></div>`,
    USDT: `<div class="form-group"><label class="form-label">USDT Address (TRC20)</label><input class="form-input" id="wf-1" placeholder="T..."></div>`,
  };
  document.getElementById('w-fields').innerHTML = T[m] || '';
}

function calcFee() {
  const amt = parseFloat(document.getElementById('w-amount').value) || 0;
  const fee = parseFloat((amt * feePct / 100).toFixed(2));
  const net = parseFloat((amt - fee).toFixed(2));
  const box = document.getElementById('fee-box');
  if (amt > 0) {
    box.style.display = '';
    document.getElementById('fb-amt').textContent  = '₹' + fmt(amt);
    document.getElementById('fb-fee').textContent  = '₹' + fmt(fee);
    document.getElementById('fb-net').textContent  = '₹' + fmt(net);
  } else { box.style.display = 'none'; }
}

function getDetail() {
  const m = document.getElementById('w-method').value;
  if (m === 'UPI')  return { upi_id: document.getElementById('wf-1')?.value?.trim() };
  if (m === 'USDT') return { address: document.getElementById('wf-1')?.value?.trim() };
  return {
    account: document.getElementById('wf-1')?.value?.trim(),
    ifsc:    document.getElementById('wf-2')?.value?.trim(),
    name:    document.getElementById('wf-3')?.value?.trim(),
  };
}

async function doWithdraw() {
  const amount = parseFloat(document.getElementById('w-amount').value);
  const method = document.getElementById('w-method').value;
  const detail = getDetail();
  const msg    = document.getElementById('w-msg');
  if (!amount) { msg.textContent = 'Enter an amount.'; msg.style.color = 'var(--red)'; return; }
  const r = await fetch('/api/withdraw.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ amount, method, account_detail: JSON.stringify(detail) }),
  });
  const d = await r.json();
  msg.textContent = d.ok ? `✓ Request submitted! Fee: ₹${fmt(d.fee)}, Net: ₹${fmt(d.net)}` : '✗ ' + d.msg;
  msg.style.color = d.ok ? 'var(--accent)' : 'var(--red)';
  if (d.ok) { document.getElementById('w-amount').value = ''; document.getElementById('fee-box').style.display = 'none'; init(); }
}

const fmt = n => parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
init();
</script>
</body>
</html>
