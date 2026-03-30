<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'wallet';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Wallet — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>


<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="page-content">

    <div class="page-hero">
      <h1>💳 Wallet</h1>
      <p>Manage your balance, deposits, withdrawals and transfers.</p>
    </div>

    <!-- Balance hero -->
    <div class="wallet-hero" id="wallet-hero">
      <div class="wallet-hero-label">Available Balance</div>
      <div class="wallet-hero-amount"><span>₹</span><span id="hero-bal">…</span></div>
      <div class="wallet-actions">
        <button class="btn btn-primary btn-sm" onclick="openModal('deposit')">⬆ Deposit</button>
        <button class="btn btn-surface btn-sm" onclick="openModal('withdraw')">⬇ Withdraw</button>
        <button class="btn btn-surface btn-sm" onclick="openModal('transfer')">↗ Transfer</button>
      </div>
    </div>

    <!-- Quick stats -->
    <div class="stat-row">
      <div class="stat-pill"><div class="stat-pill-label">Total Referrals</div><div class="stat-pill-value" id="s-refs">—</div></div>
      <div class="stat-pill"><div class="stat-pill-label">Referral Bonus</div><div class="stat-pill-value text-accent" id="s-refbonus">—</div></div>
      <div class="stat-pill"><div class="stat-pill-label">Agent Level</div><div class="stat-pill-value text-gold" id="s-agent">—</div></div>
    </div>

    <!-- Referral code -->
    <div class="card mb-4">
      <div class="card-body">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
          <div>
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:4px">Your Referral Code</div>
            <div style="font-size:22px;font-weight:800;letter-spacing:3px;color:var(--accent)" id="ref-code"><?= htmlspecialchars($user['referral_code']) ?></div>
          </div>
          <button class="btn btn-surface btn-sm" onclick="copyRef()">📋 Copy Link</button>
        </div>
      </div>
    </div>

    <!-- Recent transactions -->
    <div class="section-header">
      <div class="section-title"><span class="dot"></span> Recent Transactions</div>
      <a href="/history.php" style="font-size:12px;color:var(--accent);text-decoration:none">View All →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Type</th><th>Amount</th><th>Balance After</th><th>Note</th><th>Date</th></tr></thead>
        <tbody id="txn-body"><tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>

  </main>
</div>

<!-- DEPOSIT MODAL -->
<div class="modal-bg" id="modal-deposit">
  <div class="modal">
    <button class="modal-close" onclick="closeModal('deposit')">×</button>
    <div class="modal-title">Deposit Funds</div>
    <div class="modal-sub">Submit proof — admin credits within 30 min</div>
    <div class="form-group"><label class="form-label">Amount (₹)</label><input class="form-input" type="number" id="d-amt" min="100"></div>
    <div class="form-group"><label class="form-label">Method</label>
      <select class="form-input form-select" id="d-method"><option value="UPI">UPI</option><option value="BANK">Bank Transfer</option><option value="USDT">USDT (TRC20)</option></select>
    </div>
    <div class="form-group"><label class="form-label">Transaction Reference / UTR</label><input class="form-input" type="text" id="d-ref" placeholder="UTR1234567890"></div>
    <button class="btn btn-primary btn-full" onclick="doDeposit()">Submit Request</button>
    <div id="d-msg" style="margin-top:10px;font-size:13px"></div>
  </div>
</div>

<!-- WITHDRAW MODAL -->
<div class="modal-bg" id="modal-withdraw">
  <div class="modal">
    <button class="modal-close" onclick="closeModal('withdraw')">×</button>
    <div class="modal-title">Withdraw Funds</div>
    <div class="modal-sub">Balance deducted immediately, processed within 24h</div>
    <div class="form-group"><label class="form-label">Amount (₹)</label><input class="form-input" type="number" id="w-amt" min="200"></div>
    <div class="form-group"><label class="form-label">Method</label>
      <select class="form-input form-select" id="w-method" onchange="renderWFields()"><option value="UPI">UPI</option><option value="BANK">Bank Transfer</option><option value="USDT">USDT (TRC20)</option></select>
    </div>
    <div id="w-fields"></div>
    <div style="font-size:11px;color:var(--muted);margin-bottom:12px">Fee: <span id="w-fee-note">…</span>% deducted</div>
    <button class="btn btn-primary btn-full" onclick="doWithdraw()">Request Withdrawal</button>
    <div id="w-msg" style="margin-top:10px;font-size:13px"></div>
  </div>
</div>

<!-- TRANSFER MODAL -->
<div class="modal-bg" id="modal-transfer">
  <div class="modal">
    <button class="modal-close" onclick="closeModal('transfer')">×</button>
    <div class="modal-title">Transfer Funds</div>
    <div class="modal-sub">Send to another user's wallet instantly</div>
    <div class="form-group"><label class="form-label">Recipient Phone</label>
      <input class="form-input" type="tel" id="t-phone" placeholder="+91xxxxxxxxxx" oninput="lookupUser()">
      <div id="t-lookup" style="font-size:12px;margin-top:4px;min-height:16px"></div>
    </div>
    <div class="form-group"><label class="form-label">Amount (₹)</label><input class="form-input" type="number" id="t-amt" min="10"></div>
    <div style="font-size:11px;color:var(--muted);margin-bottom:12px">Fee: <span id="t-fee-note">…</span>% deducted</div>
    <button class="btn btn-primary btn-full" onclick="doTransfer()">Send Money</button>
    <div id="t-msg" style="margin-top:10px;font-size:13px"></div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
async function init() {
  const r = await fetch('/api/wallet_info.php');
  const d = await r.json();
  if (!d.ok) return;
  const b = fmt(d.balance);
  document.getElementById('hero-bal').textContent = b;
  document.getElementById('nav-bal').textContent  = b;
  document.getElementById('s-refs').textContent   = d.total_referrals;
  document.getElementById('s-refbonus').textContent = '₹' + fmt(d.total_ref_bonus);
  document.getElementById('s-agent').textContent  = ['Regular','Agent','Super Agent'][d.agent_level]||'Regular';

  // Transactions
  const CREDIT = new Set(['deposit','transfer_in','commission','referral_bonus','admin_credit']);
  const body = document.getElementById('txn-body');
  if (!d.transactions?.length) { body.innerHTML='<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted)">No transactions yet.</td></tr>'; return; }
  body.innerHTML = d.transactions.map(t => {
    const pos = CREDIT.has(t.type);
    return `<tr>
      <td><span class="badge ${pos?'badge-win':'badge-lose'}">${t.type.replace(/_/g,' ')}</span></td>
      <td style="${pos?'color:var(--accent)':'color:var(--muted)'}">${pos?'+':'-'}₹${fmt(t.amount)}</td>
      <td>₹${fmt(t.balance_after)}</td>
      <td style="color:var(--muted);font-size:11px;max-width:140px;overflow:hidden;text-overflow:ellipsis">${t.note||'—'}</td>
      <td style="color:var(--muted);font-size:11px">${t.created_at.slice(0,16)}</td>
    </tr>`;
  }).join('');

  // Config for fee notes
  const cr = await fetch('/api/config_public.php');
  const cd = await cr.json();
  if (cd.ok) {
    document.getElementById('w-fee-note').textContent = cd.withdrawal_fee_pct;
    document.getElementById('t-fee-note').textContent = cd.transfer_fee_pct;
  }
  renderWFields();
}

function openModal(n) { document.getElementById('modal-'+n).classList.add('open'); }
function closeModal(n){ document.getElementById('modal-'+n).classList.remove('open'); }
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg)bg.classList.remove('open')}));

function renderWFields() {
  const m = document.getElementById('w-method').value;
  const T = {
    UPI:  '<div class="form-group"><label class="form-label">UPI ID</label><input class="form-input" id="wf-upi" placeholder="name@upi"></div>',
    BANK: '<div class="form-group"><label class="form-label">Account Number</label><input class="form-input" id="wf-acc"></div><div class="form-group"><label class="form-label">IFSC</label><input class="form-input" id="wf-ifsc"></div><div class="form-group"><label class="form-label">Account Name</label><input class="form-input" id="wf-name"></div>',
    USDT: '<div class="form-group"><label class="form-label">TRC20 Address</label><input class="form-input" id="wf-usdt" placeholder="T..."></div>',
  };
  document.getElementById('w-fields').innerHTML = T[m]||'';
}

let luTimer=null;
function lookupUser() {
  clearTimeout(luTimer);
  const ph = document.getElementById('t-phone').value.trim();
  const el = document.getElementById('t-lookup');
  if (ph.length < 7) { el.textContent=''; return; }
  el.textContent='Looking up…'; el.style.color='var(--muted)';
  luTimer=setTimeout(async()=>{
    const r=await fetch('/api/lookup_user.php?phone='+encodeURIComponent(ph));
    const d=await r.json();
    if(d.ok){el.textContent='✓ '+d.username;el.style.color='var(--accent)'}
    else{el.textContent='User not found';el.style.color='var(--red)'}
  },400);
}

async function doDeposit(){
  const amount=parseFloat(document.getElementById('d-amt').value);
  const method=document.getElementById('d-method').value;
  const ref=document.getElementById('d-ref').value.trim();
  if(!amount||!ref){showMsg('d-msg','Fill all fields','var(--red)');return}
  const r=await post('/api/deposit.php',{amount,method,txn_reference:ref});
  showMsg('d-msg',r.ok?'✓ Request submitted! Awaiting approval.':'✗ '+r.msg,r.ok?'var(--accent)':'var(--red)');
}

async function doWithdraw(){
  const amount=parseFloat(document.getElementById('w-amt').value);
  const method=document.getElementById('w-method').value;
  let detail={};
  if(method==='UPI')  detail={upi_id:document.getElementById('wf-upi')?.value};
  if(method==='BANK') detail={account:document.getElementById('wf-acc')?.value,ifsc:document.getElementById('wf-ifsc')?.value,name:document.getElementById('wf-name')?.value};
  if(method==='USDT') detail={address:document.getElementById('wf-usdt')?.value};
  const r=await post('/api/withdraw.php',{amount,method,account_detail:JSON.stringify(detail)});
  showMsg('w-msg',r.ok?`✓ Submitted. Fee: ₹${fmt(r.fee)}, Net: ₹${fmt(r.net)}`:'✗ '+r.msg,r.ok?'var(--accent)':'var(--red)');
  if(r.ok)init();
}

async function doTransfer(){
  const phone=document.getElementById('t-phone').value.trim();
  const amount=parseFloat(document.getElementById('t-amt').value);
  const r=await post('/api/transfer.php',{receiver_phone:phone,amount});
  showMsg('t-msg',r.ok?`✓ Sent! Fee: ₹${fmt(r.fee)}`:'✗ '+r.msg,r.ok?'var(--accent)':'var(--red)');
  if(r.ok)init();
}

function copyRef(){
  const link=location.origin+'/login.php?ref='+document.getElementById('ref-code').textContent;
  navigator.clipboard.writeText(link).then(()=>showToast('Referral link copied!'));
}

function showMsg(id,msg,color){const el=document.getElementById(id);el.textContent=msg;el.style.color=color}
const post=async(url,body)=>{const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});return r.json()};
const fmt=n=>parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2});
function showToast(msg,ok=true){const el=document.getElementById('toast');el.textContent=msg;el.className='toast show '+(ok?'ok':'err');setTimeout(()=>el.className='toast',3000)}

init();
</script>
</body>
</html>
