<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'history';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>History — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
</head>
<body>

<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="page-content">
    <div class="page-hero"><h1>📋 History</h1><p>All wallet transactions.</p></div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
      <?php foreach([''=>'All','deposit'=>'Deposits','withdrawal'=>'Withdrawals','transfer_in,transfer_out'=>'Transfers','commission'=>'Commissions','referral_bonus'=>'Referral'] as $val=>$lbl): ?>
      <button class="btn btn-surface btn-sm filter-btn <?= $val===''?'active':'' ?>" data-type="<?= $val ?>"><?= $lbl ?></button>
      <?php endforeach; ?>
    </div>

    <div class="table-wrap">
      <table>
        <thead><tr><th>Type</th><th>Amount</th><th>Fee</th><th>Balance After</th><th>Note</th><th>Date</th></tr></thead>
        <tbody id="hist-body"><tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">Loading…</td></tr></tbody>
      </table>
    </div>
    <div id="pages" style="display:flex;gap:8px;justify-content:center;margin-top:16px"></div>
  </main>
</div>
<div class="toast" id="toast"></div>
<script>
const CREDIT=new Set(['deposit','transfer_in','commission','referral_bonus','admin_credit']);
let currentType='',currentPage=1;

async function load(){
  const r=await fetch(`/api/txn_history.php?type=${currentType}&page=${currentPage}&per_page=30`);
  const d=await r.json();
  const body=document.getElementById('hist-body');
  if(!d.ok||!d.rows.length){body.innerHTML='<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">No transactions found.</td></tr>';return}
  body.innerHTML=d.rows.map(t=>{
    const pos=CREDIT.has(t.type);
    return`<tr>
      <td><span class="badge ${pos?'badge-win':'badge-lose'}">${t.type.replace(/_/g,' ')}</span></td>
      <td style="${pos?'color:var(--accent)':'color:var(--muted)'}">${pos?'+':'-'}₹${fmt(t.amount)}</td>
      <td style="color:var(--muted)">${+t.fee>0?'₹'+fmt(t.fee):'—'}</td>
      <td>₹${fmt(t.balance_after)}</td>
      <td style="color:var(--muted);font-size:11px;max-width:150px;overflow:hidden;text-overflow:ellipsis">${t.note||'—'}</td>
      <td style="color:var(--muted);font-size:11px">${t.created_at.slice(0,16)}</td>
    </tr>`;
  }).join('');
  // Pagination
  const pg=document.getElementById('pages');
  pg.innerHTML=d.total_pages>1?Array.from({length:Math.min(d.total_pages,8)},(_,i)=>`<button class="btn btn-surface btn-sm${i+1===currentPage?' active':''}" onclick="goPage(${i+1})">${i+1}</button>`).join(''):'';
}

document.querySelectorAll('.filter-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.filter-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active'); currentType=btn.dataset.type; currentPage=1; load();
  });
});
function goPage(n){currentPage=n;load()}
const fmt=n=>parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2});

// Load nav balance
fetch('/api/wallet_info.php').then(r=>r.json()).then(d=>{if(d.ok)document.getElementById('nav-bal').textContent=parseFloat(d.balance).toLocaleString('en-IN',{minimumFractionDigits:2})});
load();
</script>
</body>
</html>

