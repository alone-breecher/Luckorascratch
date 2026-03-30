<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_user();
$active_page = 'scratch';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Scratch Card — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
<style>
/* ── Scratch-specific styles ───────────────────── */
.scratch-layout { display: grid; gap: 16px; }
@media (min-width: 860px) {
  .scratch-layout { grid-template-columns: 1fr 360px; align-items: start; }
  .scratch-col-right { order: -1; }
}

/* Card stage */
.card-stage { display: flex; justify-content: center; padding: 0 0 16px; }
.scratch-wrap {
  position: relative; width: 100%; max-width: 400px; height: 240px;
  border-radius: 14px; overflow: hidden; cursor: crosshair;
  user-select: none; touch-action: none;
  box-shadow: 0 0 0 1px var(--border), 0 8px 32px rgba(0,0,0,.5);
}
.scratch-result {
  position: absolute; inset: 0;
  display: flex; flex-direction: column;
  align-items: center; justify-content: center; gap: 6px;
  background: linear-gradient(145deg,#0a1c2a,#0d2235);
}
.res-emoji  { font-size: 48px; line-height: 1; }
.res-title  { font-size: 16px; font-weight: 700; }
.res-title.lose       { color: var(--muted); }
.res-title.small_win  { color: var(--accent); }
.res-title.medium_win { color: var(--blue); }
.res-title.jackpot    { color: var(--gold); text-shadow: 0 0 20px rgba(245,197,24,.6); }
.res-amount { font-size: 28px; font-weight: 800; }
.res-amount.pos { color: var(--accent); }
.res-amount.neg { color: var(--muted); }
.res-hint   { font-size: 11px; color: var(--muted); }
#scratch-canvas { position: absolute; inset: 0; border-radius: 14px; touch-action: none; }

@keyframes revealPop { 0%{transform:scale(.9);opacity:.6}65%{transform:scale(1.03)}100%{transform:scale(1);opacity:1} }
.scratch-result.revealed { animation: revealPop .4s cubic-bezier(.34,1.3,.64,1) forwards; }

/* Bet options */
.bet-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 6px; margin-bottom: 12px; }
.bet-chip {
  background: var(--bg); border: 1px solid var(--border);
  color: var(--text2); padding: 8px 4px; border-radius: 6px;
  font-size: 13px; font-weight: 600; cursor: pointer;
  text-align: center; transition: all .15s;
}
.bet-chip:hover  { border-color: var(--accent); color: var(--accent); }
.bet-chip.active { background: rgba(0,231,1,.1); border-color: var(--accent); color: var(--accent); }

/* Payout table */
.payout-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 9px 0; border-bottom: 1px solid rgba(47,69,83,.5);
  font-size: 13px;
}
.payout-row:last-child { border: none; }
.payout-label { display: flex; align-items: center; gap: 8px; color: var(--text2); }
.payout-pct { font-weight: 700; font-size: 12px; color: var(--muted); }
.payout-range { font-weight: 700; color: var(--text); }

/* Win popup */
.result-popup {
  position: fixed; inset: 0; background: rgba(0,0,0,.85);
  backdrop-filter: blur(8px); z-index: 350;
  display: none; align-items: center; justify-content: center; padding: 20px;
}
.result-popup.open { display: flex; }
.result-card {
  background: var(--bg2); border: 1px solid var(--border);
  border-radius: 16px; padding: 32px 24px; max-width: 360px; width: 100%;
  text-align: center;
  animation: modalIn .35s cubic-bezier(.34,1.2,.64,1);
}
.result-card.win     { border-color: rgba(0,231,1,.3); box-shadow: 0 0 60px rgba(0,231,1,.1); }
.result-card.jackpot { border-color: rgba(245,197,24,.4); box-shadow: 0 0 80px rgba(245,197,24,.15); }
.rc-emoji  { font-size: 60px; margin-bottom: 12px; }
.rc-title  { font-size: 22px; font-weight: 800; margin-bottom: 6px; }
.rc-title.win     { color: var(--accent); }
.rc-title.jackpot { color: var(--gold); }
.rc-title.lose    { color: var(--muted); }
.rc-amount { font-size: 36px; font-weight: 800; margin-bottom: 8px; }
.rc-amount.pos { color: var(--accent); }
.rc-amount.neg { color: var(--muted); font-size: 22px; }
.rc-sub { font-size: 12px; color: var(--muted); margin-bottom: 6px; }
.rc-bal { font-size: 13px; color: var(--text2); margin-bottom: 22px; }
.rc-actions { display: flex; gap: 8px; justify-content: center; }

/* Scratch progress bar */
.scratch-progress { height: 3px; background: var(--border); border-radius: 99px; margin-bottom: 12px; overflow: hidden; }
.scratch-progress-fill { height: 100%; background: var(--accent); border-radius: 99px; width: 0; transition: width .1s; }
</style>
</head>
<body>

<canvas id="confetti-canvas"></canvas>



<?php include 'includes/topnav.php'; ?>

<div class="app-shell">
  <?php include 'includes/sidebar.php'; ?>
  

  <main class="page-content">

    <div class="page-hero">
      <h1>🎴 Scratch Card</h1>
      <p>Scratch to reveal your reward. Results powered by server-side CSPRNG.</p>
    </div>

    <div id="disabled-banner" class="alert alert-err" style="display:none;margin-bottom:16px">
      🔒 Scratch cards are currently disabled.
    </div>

    <!-- Stats -->
    <div class="stat-row">
      <div class="stat-pill"><div class="stat-pill-label">Balance</div><div class="stat-pill-value text-accent">₹<span id="bal-val">…</span></div></div>
      <div class="stat-pill"><div class="stat-pill-label">Plays Today</div><div class="stat-pill-value" id="plays-today">—</div></div>
      <div class="stat-pill"><div class="stat-pill-label">Total Won</div><div class="stat-pill-value text-gold">₹<span id="total-won">—</span></div></div>
    </div>

    <div class="scratch-layout">

      <!-- LEFT: scratch card + play -->
      <div>
        <div class="card" style="margin-bottom:16px">
          <div class="card-body">

            <!-- Scratch card -->
            <div class="card-stage">
              <div class="scratch-wrap" id="scratch-wrap">
                <div class="scratch-result" id="scratch-result">
                  <div class="res-emoji"  id="res-emoji">🎴</div>
                  <div class="res-title"  id="res-title">Ready to play</div>
                  <div class="res-amount" id="res-amount"></div>
                  <div class="res-hint"   id="res-hint">Pick a bet below and hit Play</div>
                </div>
                <canvas id="scratch-canvas" style="display:none"></canvas>
              </div>
            </div>

            <!-- Scratch progress -->
            <div class="scratch-progress"><div class="scratch-progress-fill" id="scratch-bar"></div></div>

            <!-- Bet selector -->
            <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:8px">Select Bet</div>
            <div class="bet-grid" id="bet-grid"></div>

            <!-- Play button -->
            <button class="btn btn-primary btn-full btn-lg" id="play-btn" onclick="startPlay()">
              🎴 Play Card
            </button>
            <div style="text-align:center;font-size:11px;color:var(--muted);margin-top:8px" id="cost-note">Cost: ₹10 per card</div>

          </div>
        </div>

        <!-- History table -->
        <div class="section-header">
          <div class="section-title"><span class="dot"></span> Recent Plays</div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Result</th><th>Cost</th><th>Won</th><th>Net</th><th>Time</th></tr></thead>
            <tbody id="history-body">
              <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted)">Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- RIGHT: odds panel -->
      <div class="scratch-col-right">
        <div class="card">
          <div class="card-body">
            <div style="font-size:13px;font-weight:700;margin-bottom:14px">Reward Odds</div>

            <div class="payout-row">
              <div class="payout-label"><span style="font-size:20px">😔</span><div><div style="font-weight:600">No Win</div><div style="font-size:11px;color:var(--muted)">₹0</div></div></div>
              <div style="text-align:right"><div class="payout-pct" id="p-lose">60%</div></div>
            </div>
            <div class="payout-row">
              <div class="payout-label"><span style="font-size:20px">🎉</span><div><div style="font-weight:600;color:var(--accent)">Small Win</div><div class="payout-range" id="p-small-r" style="font-size:11px">₹15–30</div></div></div>
              <div style="text-align:right"><div class="payout-pct" id="p-small">30%</div></div>
            </div>
            <div class="payout-row">
              <div class="payout-label"><span style="font-size:20px">🏆</span><div><div style="font-weight:600;color:var(--blue)">Nice Win</div><div class="payout-range" id="p-med-r" style="font-size:11px">₹50–150</div></div></div>
              <div style="text-align:right"><div class="payout-pct" id="p-med">9%</div></div>
            </div>
            <div class="payout-row">
              <div class="payout-label"><span style="font-size:20px">💰</span><div><div style="font-weight:600;color:var(--gold)">Jackpot</div><div class="payout-range" id="p-jack-r" style="font-size:11px">₹500–2000</div></div></div>
              <div style="text-align:right"><div class="payout-pct" id="p-jack" style="color:var(--gold)">1%</div></div>
            </div>

            <div style="margin-top:16px;padding:12px;background:var(--bg);border-radius:8px;font-size:11px;color:var(--muted);line-height:1.7">
              🔒 All results are generated server-side using cryptographically secure randomness. Outcomes cannot be predicted or manipulated.
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

<!-- Result popup -->
<div class="result-popup" id="result-popup" onclick="bgClose(event)">
  <div class="result-card" id="result-card">
    <div class="rc-emoji"  id="rc-emoji">🎴</div>
    <div class="rc-title"  id="rc-title">Result</div>
    <div class="rc-amount" id="rc-amount"></div>
    <div class="rc-sub"    id="rc-sub"></div>
    <div class="rc-bal"    id="rc-bal"></div>
    <div class="rc-actions">
      <button class="btn btn-primary" onclick="playAgain()">Play Again</button>
      <button class="btn btn-ghost"   onclick="closePopup()">Close</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
// ── State ──────────────────────────────────────────────
let gState='idle', gResult=null, drawing=false, scratched=0;
let canvas, ctx, CW, CH;
let bet=10, enabled=true, daily=10;

// ── Init ───────────────────────────────────────────────
async function init() {
  try {
    const r = await fetch('/api/scratch_odds.php');
    if (!r.ok) throw new Error('HTTP ' + r.status);
    const d = await r.json();
    if (!d.ok) throw new Error(d.msg || 'Failed to load config');

    enabled = d.enabled; daily = d.daily_limit; bet = d.cost;

    document.getElementById('cost-note').textContent = 'Cost: ₹' + d.cost + ' per card';
    document.getElementById('p-lose').textContent    = d.lose_pct    + '%';
    document.getElementById('p-small').textContent   = d.small_pct   + '%';
    document.getElementById('p-med').textContent     = d.medium_pct  + '%';
    document.getElementById('p-jack').textContent    = d.jackpot_pct + '%';
    document.getElementById('p-small-r').textContent = '₹'+d.small_min+'–'+d.small_max;
    document.getElementById('p-med-r').textContent   = '₹'+d.medium_min+'–'+d.medium_max;
    document.getElementById('p-jack-r').textContent  = '₹'+d.jackpot_min+'–'+d.jackpot_max;

    buildBets(d.cost);

    if (!enabled) {
      document.getElementById('disabled-banner').style.display = '';
      document.getElementById('play-btn').disabled = true;
    }
  } catch(e) {
    // Non-fatal: use defaults and still allow play attempt
    console.warn('Config load:', e.message);
    buildBets(10);
  }
  await refreshStats();
}

function buildBets(base) {
  const grid = document.getElementById('bet-grid');
  grid.innerHTML = '';
  [1,2,5,10].forEach((m,i) => {
    const v = base * m;
    const el = document.createElement('button');
    el.className = 'bet-chip' + (i===0?' active':'');
    el.textContent = '₹' + v;
    el.onclick = () => { document.querySelectorAll('.bet-chip').forEach(b=>b.classList.remove('active')); el.classList.add('active'); bet=v; };
    grid.appendChild(el);
  });
  bet = base;
}

async function refreshStats() {
  try {
    const [wr, sr] = await Promise.all([
      fetch('/api/wallet_info.php'),
      fetch('/api/scratch_history.php'),
    ]);
    const [wd, sd] = await Promise.all([wr.json(), sr.json()]);

    if (wd.ok) {
      const b = fmt(wd.balance);
      document.getElementById('nav-bal').textContent  = b;
      document.getElementById('bal-val').textContent  = b;
    }
    if (sd.ok) {
      document.getElementById('total-won').textContent = fmt(sd.stats.total_won);
      const today = new Date().toISOString().slice(0,10);
      const pt = (sd.rows||[]).filter(r=>r.created_at.startsWith(today)).length;
      document.getElementById('plays-today').textContent = pt + (daily ? ' / '+daily : '');
      renderHistory(sd.rows||[]);
    }
  } catch(e) { console.warn('Stats:', e.message); }
}

function renderHistory(rows) {
  const body = document.getElementById('history-body');
  const L = {lose:'No Win',small_win:'Small Win',medium_win:'Nice Win',jackpot:'Jackpot'};
  const BC = {lose:'badge-lose',small_win:'badge-win',medium_win:'badge-medium',jackpot:'badge-jackpot'};
  if (!rows.length) {
    body.innerHTML='<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted)">No plays yet — play your first card!</td></tr>';
    return;
  }
  body.innerHTML = rows.slice(0,20).map(r => {
    const net = parseFloat(r.win_amount) - parseFloat(r.bet_amount);
    const nc  = net>=0 ? 'color:var(--accent)' : 'color:var(--muted)';
    return `<tr>
      <td><span class="badge ${BC[r.result]||'badge-lose'}">${L[r.result]||r.result}</span></td>
      <td style="color:var(--muted)">₹${fmt(r.bet_amount)}</td>
      <td>${+r.win_amount>0?'<span style="color:var(--accent)">₹'+fmt(r.win_amount)+'</span>':'—'}</td>
      <td style="${nc}">${net>=0?'+':''}₹${fmt(net)}</td>
      <td style="color:var(--muted);font-size:11px">${r.created_at.slice(0,16)}</td>
    </tr>`;
  }).join('');
}

// ── Play ──────────────────────────────────────────────
async function startPlay() {
  if (gState !== 'idle' || !enabled) return;
  const btn = document.getElementById('play-btn');
  btn.disabled = true;
  btn.innerHTML = '<span style="display:inline-block;animation:spin .6s linear infinite;margin-right:6px">🪙</span> Drawing card…';
  gState = 'loading';

  try {
    const r = await fetch('/api/scratch_play.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      // Send empty JSON body — API uses config cost
      body: JSON.stringify({}),
    });

    if (!r.ok) {
      const text = await r.text();
      throw new Error('Server error ' + r.status + ': ' + text.slice(0,100));
    }

    const d = await r.json();

    if (!d.ok) {
      showToast(d.msg || 'Could not play. Please try again.', false);
      resetCard(); return;
    }

    gResult = d; gState = 'scratching';
    setResultLayer(d);
    initCanvas();
    document.getElementById('scratch-canvas').style.display = 'block';
    btn.innerHTML = '✋ Scratch the card!';

    // Live balance update
    document.getElementById('nav-bal').textContent  = fmt(d.new_balance);
    document.getElementById('bal-val').textContent  = fmt(d.new_balance);

  } catch(e) {
    console.error('scratch_play error:', e);
    showToast('Error: ' + e.message, false);
    resetCard();
  }
}

function setResultLayer(d) {
  document.getElementById('res-emoji').textContent = d.emoji;
  document.getElementById('res-title').textContent = d.title;
  document.getElementById('res-title').className   = 'res-title ' + d.result;
  if (d.win_amount > 0) {
    document.getElementById('res-amount').textContent = '+₹' + fmt(d.win_amount);
    document.getElementById('res-amount').className   = 'res-amount pos';
    document.getElementById('res-hint').textContent   = 'Net: +₹' + fmt(d.net);
  } else {
    document.getElementById('res-amount').textContent = '-₹' + fmt(d.cost);
    document.getElementById('res-amount').className   = 'res-amount neg';
    document.getElementById('res-hint').textContent   = 'Better luck next time!';
  }
}

// ── Canvas ─────────────────────────────────────────────
function initCanvas() {
  canvas = document.getElementById('scratch-canvas');
  const wrap = document.getElementById('scratch-wrap');
  CW = wrap.offsetWidth; CH = wrap.offsetHeight;
  canvas.width = CW; canvas.height = CH;
  ctx = canvas.getContext('2d');
  drawSurface();
  canvas.addEventListener('mousedown',  mD);
  canvas.addEventListener('mousemove',  mM);
  canvas.addEventListener('mouseup',    mU);
  canvas.addEventListener('mouseleave', mU);
  canvas.addEventListener('touchstart', tS, {passive:false});
  canvas.addEventListener('touchmove',  tM, {passive:false});
  canvas.addEventListener('touchend',   mU);
}

function drawSurface() {
  // Stake-style dark blue surface
  const g = ctx.createLinearGradient(0,0,CW,CH);
  g.addColorStop(0,'#1a3347'); g.addColorStop(1,'#102435');
  ctx.fillStyle = g; ctx.fillRect(0,0,CW,CH);

  // Grid pattern
  ctx.strokeStyle='rgba(255,255,255,.04)'; ctx.lineWidth=1;
  for(let x=0;x<CW;x+=30){ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x,CH);ctx.stroke()}
  for(let y=0;y<CH;y+=30){ctx.beginPath();ctx.moveTo(0,y);ctx.lineTo(CW,y);ctx.stroke()}

  // Glow dots
  for(let i=0;i<60;i++){
    const x=Math.random()*CW, y=Math.random()*CH;
    const r=Math.random()*2+.5;
    ctx.fillStyle='rgba(0,231,1,0.12)'; ctx.beginPath(); ctx.arc(x,y,r,0,Math.PI*2); ctx.fill();
  }

  // Coin icons scattered
  ctx.font='18px serif'; ctx.globalAlpha=.12;
  for(let i=0;i<8;i++){ctx.fillText('🪙',Math.random()*(CW-30)+10,Math.random()*(CH-20)+20)}
  ctx.globalAlpha=1;

  // Center instruction
  ctx.fillStyle='rgba(255,255,255,.5)'; ctx.font='bold 14px Inter,sans-serif'; ctx.textAlign='center';
  ctx.fillText('SCRATCH TO REVEAL', CW/2, CH/2-8);
  ctx.font='11px Inter,sans-serif'; ctx.fillStyle='rgba(255,255,255,.25)';
  ctx.fillText('drag or tap and swipe', CW/2, CH/2+12);
}

function scratchAt(x,y) {
  ctx.globalCompositeOperation='destination-out';
  ctx.beginPath(); ctx.arc(x,y,38,0,Math.PI*2); ctx.fill();
  if (Math.random() < .15) updateProgress();
}

function updateProgress() {
  const data = ctx.getImageData(0,0,CW,CH).data;
  let c=0; for(let i=3;i<data.length;i+=4){if(data[i]===0)c++}
  scratched = c/(CW*CH);
  const pct = Math.min(scratched*100, 100);
  document.getElementById('scratch-bar').style.width = pct + '%';
  if (scratched > 0.45) autoReveal();
}

function autoReveal() {
  if (gState !== 'scratching') return;
  gState = 'done'; unbind();
  document.getElementById('scratch-bar').style.width = '100%';
  let op=1;
  const f=setInterval(()=>{op-=.1;canvas.style.opacity=Math.max(op,0);if(op<=0){clearInterval(f);canvas.style.display='none'}},16);
  document.getElementById('scratch-result').classList.add('revealed');
  setTimeout(()=>showPopup(gResult), 350);
  if (gResult?.result==='jackpot') confetti();
  refreshStats();
  const btn = document.getElementById('play-btn');
  btn.innerHTML='🎴 Play Again'; btn.disabled=false; btn.onclick=()=>{closePopup();resetCard(true)};
}

function unbind(){
  canvas.removeEventListener('mousedown',mD);canvas.removeEventListener('mousemove',mM);
  canvas.removeEventListener('mouseup',mU);canvas.removeEventListener('mouseleave',mU);
  canvas.removeEventListener('touchstart',tS);canvas.removeEventListener('touchmove',tM);canvas.removeEventListener('touchend',mU);
}

const cp=e=>{const r=canvas.getBoundingClientRect();return{x:(e.clientX||e.touches[0].clientX)-r.left,y:(e.clientY||e.touches[0].clientY)-r.top}};
function mD(e){drawing=true;const p=cp(e);scratchAt(p.x,p.y)}
function mM(e){if(!drawing)return;const p=cp(e);scratchAt(p.x,p.y)}
function mU(){drawing=false}
function tS(e){e.preventDefault();drawing=true;const p=cp(e);scratchAt(p.x,p.y)}
function tM(e){e.preventDefault();if(!drawing)return;const p=cp(e);scratchAt(p.x,p.y)}

function resetCard(auto=false){
  gState='idle';gResult=null;drawing=false;scratched=0;
  document.getElementById('scratch-result').classList.remove('revealed');
  document.getElementById('res-emoji').textContent='🎴';
  document.getElementById('res-title').textContent='Ready to play';
  document.getElementById('res-title').className='res-title';
  document.getElementById('res-amount').textContent='';
  document.getElementById('res-hint').textContent='Pick a bet below and hit Play';
  document.getElementById('scratch-bar').style.width='0';
  if(canvas){canvas.style.opacity='1';canvas.style.display='none';if(ctx)ctx.clearRect(0,0,CW,CH)}
  const btn=document.getElementById('play-btn');
  btn.innerHTML='🎴 Play Card';btn.disabled=!enabled;btn.onclick=startPlay;
  if(auto)startPlay();
}

// ── Popup ──────────────────────────────────────────────
function showPopup(d){
  const win=d.win_amount>0, jack=d.result==='jackpot';
  document.getElementById('rc-emoji').textContent=d.emoji;
  const t=document.getElementById('rc-title');
  t.textContent=d.title; t.className='rc-title '+(jack?'jackpot':win?'win':'lose');
  const a=document.getElementById('rc-amount');
  if(win){a.textContent='+₹'+fmt(d.win_amount);a.className='rc-amount pos'}
  else{a.textContent='No Win';a.className='rc-amount neg'}
  document.getElementById('result-card').className='result-card '+(jack?'jackpot':win?'win':'');
  document.getElementById('rc-sub').textContent=win?`Cost ₹${fmt(d.cost)} · Net +₹${fmt(d.net)}`:`Cost ₹${fmt(d.cost)} · Keep going!`;
  document.getElementById('rc-bal').innerHTML='Balance: <strong style="color:var(--text)">₹'+fmt(d.new_balance)+'</strong>';
  document.getElementById('result-popup').classList.add('open');
}
function bgClose(e){if(e.target===document.getElementById('result-popup'))closePopup()}
function closePopup(){document.getElementById('result-popup').classList.remove('open')}
function playAgain(){closePopup();resetCard(true)}

// ── Confetti ───────────────────────────────────────────
function confetti(){
  const cc=document.getElementById('confetti-canvas');
  cc.style.display='block';cc.width=innerWidth;cc.height=innerHeight;
  const cx=cc.getContext('2d');
  const cols=['#00e701','#f5c518','#4a90d9','#9b59b6','#e74c3c','#fff'];
  const p=Array.from({length:180},()=>({x:Math.random()*cc.width,y:Math.random()*-cc.height*.5,w:Math.random()*10+4,h:Math.random()*6+3,c:cols[Math.floor(Math.random()*cols.length)],r:Math.random()*360,vx:(Math.random()-.5)*5,vy:Math.random()*5+2,vr:(Math.random()-.5)*7}));
  let f=0;
  const a=setInterval(()=>{cx.clearRect(0,0,cc.width,cc.height);p.forEach(q=>{q.x+=q.vx;q.y+=q.vy;q.r+=q.vr;cx.save();cx.translate(q.x,q.y);cx.rotate(q.r*Math.PI/180);cx.fillStyle=q.c;cx.globalAlpha=Math.max(0,1-f/200);cx.fillRect(-q.w/2,-q.h/2,q.w,q.h);cx.restore()});if(++f>220){clearInterval(a);cc.style.display='none'}},16);
}

// ── Helpers ────────────────────────────────────────────
const fmt=n=>parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2});
function showToast(msg,ok=true){const el=document.getElementById('toast');el.textContent=msg;el.className='toast show '+(ok?'ok':'err');setTimeout(()=>el.className='toast',4000)}

// Add spin keyframe
const style=document.createElement('style');
style.textContent='@keyframes spin{to{transform:rotate(360deg)}}';
document.head.appendChild(style);

init();
</script>
</body>
</html>
