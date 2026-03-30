<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'transfer';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Transfer — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>

<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="page-content">

    <div class="page-hero">
      <h1>↗ Transfer</h1>
      <p>Send money instantly to any registered user.</p>
    </div>

    <div style="max-width:480px">
      <div class="card" style="margin-bottom:16px">
        <div class="card-body">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--border)">
            <div>
              <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:4px">Your Balance</div>
              <div style="font-size:24px;font-weight:800;color:var(--accent)">₹<span id="bal-display">…</span></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Recipient Phone</label>
            <input class="form-input" type="tel" id="recv-phone" placeholder="+91xxxxxxxxxx" oninput="lookup()">
            <div id="lookup-result" style="font-size:12px;margin-top:5px;min-height:16px"></div>
          </div>

          <div class="form-group">
            <label class="form-label">Amount (₹)</label>
            <input class="form-input" type="number" id="send-amt" placeholder="0.00" min="1" step="0.01" oninput="calcFee()">
          </div>

          <div id="fee-box" style="background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:12px;color:var(--muted);margin-bottom:16px;display:none">
            Amount: <strong id="fb-amt" style="color:var(--text)"></strong> &nbsp;·&nbsp;
            Fee (<span id="fb-pct">2</span>%): <strong id="fb-fee" style="color:var(--text)"></strong> &nbsp;·&nbsp;
            Total deducted: <strong id="fb-total" style="color:var(--accent)"></strong>
          </div>

          <button class="btn btn-primary btn-full btn-lg" id="send-btn" onclick="doTransfer()" disabled>
            Send Money →
          </button>
          <div id="send-msg" style="margin-top:10px;font-size:13px;text-align:center"></div>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <div style="font-size:13px;font-weight:700;margin-bottom:12px">Recent Transfers Sent</div>
          <div id="recent-transfers" style="font-size:13px;color:var(--muted)">Loading…</div>
        </div>
      </div>
    </div>

  </main>
</div>
<div class="toast" id="toast"></div>
<script>
let feePct = 2, recipientOk = false;
let lookupTimer = null;

async function init() {
  const [wr, cr] = await Promise.all([
    fetch('/api/wallet_info.php'),
    fetch('/api/config_public.php'),
  ]);
  const [wd, cd] = await Promise.all([wr.json(), cr.json()]);
  if (wd.ok) {
    document.getElementById('bal-display').textContent = fmt(wd.balance);
    document.getElementById('nav-bal').textContent = fmt(wd.balance);
    // Recent transfers from txn history
    const recent = wd.transactions.filter(t => t.type === 'transfer_out').slice(0, 5);
    const el = document.getElementById('recent-transfers');
    if (recent.length) {
      el.innerHTML = recent.map(t => `<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
        <span style="color:var(--text2)">${t.note || 'Transfer'}</span>
        <span style="color:var(--muted)">-₹${fmt(t.amount)}</span>
      </div>`).join('');
    } else {
      el.textContent = 'No transfers yet.';
    }
  }
  if (cd.ok) {
    feePct = parseFloat(cd.transfer_fee_pct || 2);
    document.getElementById('fb-pct').textContent = feePct;
  }
}

function lookup() {
  clearTimeout(lookupTimer);
  const ph = document.getElementById('recv-phone').value.trim();
  const el = document.getElementById('lookup-result');
  recipientOk = false; checkBtn();
  if (ph.length < 7) { el.textContent = ''; return; }
  el.textContent = 'Looking up…'; el.style.color = 'var(--muted)';
  lookupTimer = setTimeout(async () => {
    const r = await fetch('/api/lookup_user.php?phone=' + encodeURIComponent(ph));
    const d = await r.json();
    if (d.ok) {
      el.textContent = '✓ ' + d.username; el.style.color = 'var(--accent)';
      recipientOk = true;
    } else {
      el.textContent = '✗ User not found'; el.style.color = 'var(--red)';
      recipientOk = false;
    }
    checkBtn();
  }, 400);
}

function calcFee() {
  const amt = parseFloat(document.getElementById('send-amt').value) || 0;
  const fee = parseFloat((amt * feePct / 100).toFixed(2));
  const box = document.getElementById('fee-box');
  if (amt > 0) {
    box.style.display = '';
    document.getElementById('fb-amt').textContent   = '₹' + fmt(amt);
    document.getElementById('fb-fee').textContent   = '₹' + fmt(fee);
    document.getElementById('fb-total').textContent = '₹' + fmt(amt + fee);
  } else {
    box.style.display = 'none';
  }
  checkBtn();
}

function checkBtn() {
  const amt = parseFloat(document.getElementById('send-amt').value) || 0;
  document.getElementById('send-btn').disabled = !(recipientOk && amt > 0);
}

async function doTransfer() {
  const phone  = document.getElementById('recv-phone').value.trim();
  const amount = parseFloat(document.getElementById('send-amt').value);
  const btn    = document.getElementById('send-btn');
  const msg    = document.getElementById('send-msg');
  btn.disabled = true; btn.textContent = 'Sending…';
  const r = await fetch('/api/transfer.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ receiver_phone: phone, amount }),
  });
  const d = await r.json();
  msg.textContent = d.ok ? `✓ Sent! Fee charged: ₹${fmt(d.fee)}` : '✗ ' + d.msg;
  msg.style.color = d.ok ? 'var(--accent)' : 'var(--red)';
  if (d.ok) {
    document.getElementById('recv-phone').value = '';
    document.getElementById('send-amt').value   = '';
    document.getElementById('fee-box').style.display = 'none';
    recipientOk = false; checkBtn();
    init();
  }
  btn.textContent = 'Send Money →';
  if (!d.ok) checkBtn();
}

const fmt = n => parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
init();
</script>
</body>
</html>
