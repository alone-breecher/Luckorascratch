<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'deposit';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Deposit — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>

<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="page-content">

    <div class="page-hero">
      <h1>⬆ Deposit</h1>
      <p>Add funds to your wallet. Credited after admin verification.</p>
    </div>

    <div style="max-width:560px">

      <!-- Method selector -->
      <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
        <?php foreach(['UPI'=>'📲 UPI','BANK'=>'🏦 Bank','USDT'=>'₮ USDT'] as $val=>$lbl): ?>
        <button class="btn btn-surface method-btn <?= $val==='UPI'?'active':'' ?>" data-method="<?= $val ?>" onclick="selectMethod(this,'<?= $val ?>')"><?= $lbl ?></button>
        <?php endforeach; ?>
      </div>

      <!-- Payment details card -->
      <div class="card" style="margin-bottom:16px">
        <div class="card-body">
          <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:14px">Send Payment To</div>

          <div id="pay-UPI">
            <div style="margin-bottom:10px">
              <div style="font-size:11px;color:var(--muted);margin-bottom:3px">UPI ID</div>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="font-size:16px;font-weight:700;color:var(--accent)" id="upi-id-val">yourname@upi</div>
                <button class="btn btn-surface btn-sm" onclick="copy('upi-id-val')">Copy</button>
              </div>
            </div>
            <div style="font-size:12px;color:var(--muted)">Payee Name: <strong style="color:var(--text)">GameWallet Payments</strong></div>
          </div>

          <div id="pay-BANK" style="display:none">
            <?php foreach(['Account Name'=>'GameWallet Ltd.','Account Number'=>'000123456789','IFSC Code'=>'SBIN0001234','Account Type'=>'Current'] as $label=>$val): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)">
              <span style="font-size:12px;color:var(--muted)"><?= $label ?></span>
              <div style="display:flex;align-items:center;gap:8px">
                <strong style="font-size:13px"><?= $val ?></strong>
                <button class="btn btn-surface btn-sm" onclick="copyText('<?= $val ?>')">Copy</button>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div id="pay-USDT" style="display:none">
            <div style="font-size:11px;color:var(--muted);margin-bottom:6px">Network: <strong style="color:var(--text)">TRON (TRC20)</strong></div>
            <div style="font-size:11px;color:var(--muted);margin-bottom:6px">Address</div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <div style="font-size:13px;font-weight:700;color:var(--accent);word-break:break-all" id="usdt-addr-val">TYOUR_TRC20_ADDRESS_HERE</div>
              <button class="btn btn-surface btn-sm" onclick="copy('usdt-addr-val')">Copy</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Steps -->
      <div class="card" style="margin-bottom:16px">
        <div class="card-body">
          <div style="font-size:13px;font-weight:700;margin-bottom:12px">How to deposit</div>
          <?php foreach([
            'Copy the payment details above and complete your transfer.',
            'Note your UTR / Transaction ID from your banking app.',
            'Enter the amount and reference number below and submit.',
            'Admin will verify and credit your wallet within 30 minutes.',
          ] as $i=>$step): ?>
          <div style="display:flex;gap:12px;padding:8px 0;border-bottom:1px solid rgba(47,69,83,.5)">
            <div style="width:22px;height:22px;background:var(--accent);color:#000;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0"><?= $i+1 ?></div>
            <div style="font-size:13px;color:var(--text2)"><?= $step ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Submit form -->
      <div class="card">
        <div class="card-body">
          <div style="font-size:13px;font-weight:700;margin-bottom:14px">Submit Your Payment</div>
          <div class="form-group">
            <label class="form-label">Amount You Sent (₹)</label>
            <input class="form-input" type="number" id="d-amount" placeholder="0.00" min="100" step="0.01">
          </div>
          <div class="form-group">
            <label class="form-label">Transaction Reference / UTR</label>
            <input class="form-input" type="text" id="d-ref" placeholder="e.g. 407812345678">
          </div>
          <button class="btn btn-primary btn-full btn-lg" onclick="doDeposit()">Submit Deposit Request</button>
          <div id="d-msg" style="margin-top:12px;font-size:13px;text-align:center"></div>
        </div>
      </div>

    </div>
  </main>
</div>
<div class="toast" id="toast"></div>
<script>
let selectedMethod = 'UPI';

function selectMethod(el, method) {
  document.querySelectorAll('.method-btn').forEach(b => {
    b.classList.remove('active');
    b.style.borderColor = '';
    b.style.color = '';
  });
  el.classList.add('active');
  selectedMethod = method;
  ['UPI','BANK','USDT'].forEach(m => {
    document.getElementById('pay-' + m).style.display = m === method ? '' : 'none';
  });
}

function copy(id) {
  const el = document.getElementById(id);
  navigator.clipboard.writeText(el.textContent.trim()).then(() => showToast('Copied!'));
}
function copyText(text) {
  navigator.clipboard.writeText(text).then(() => showToast('Copied!'));
}

async function doDeposit() {
  const amount = parseFloat(document.getElementById('d-amount').value);
  const ref    = document.getElementById('d-ref').value.trim();
  const msg    = document.getElementById('d-msg');
  if (!amount || !ref) { msg.textContent = 'Please enter amount and reference.'; msg.style.color = 'var(--red)'; return; }
  const r = await fetch('/api/deposit.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ amount, method: selectedMethod, txn_reference: ref }),
  });
  const d = await r.json();
  msg.textContent = d.ok ? '✓ Request submitted! Awaiting admin approval.' : '✗ ' + d.msg;
  msg.style.color = d.ok ? 'var(--accent)' : 'var(--red)';
  if (d.ok) { document.getElementById('d-amount').value = ''; document.getElementById('d-ref').value = ''; }
}

function showToast(msg) { const el=document.createElement('div'); el.className='toast show ok'; el.textContent=msg; document.body.appendChild(el); setTimeout(()=>el.remove(),2500); }

fetch('/api/wallet_info.php').then(r=>r.json()).then(d=>{ if(d.ok) document.getElementById('nav-bal').textContent=parseFloat(d.balance).toLocaleString('en-IN',{minimumFractionDigits:2}); });
</script>
</body>
</html>
