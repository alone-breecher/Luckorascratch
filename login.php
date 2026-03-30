<?php
require_once __DIR__ . '/includes/auth.php';
if (auth_user()) { header('Location: /home.php'); exit; }

$err = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = user_login($_POST['phone'] ?? '', $_POST['password'] ?? '');
    if ($res['ok']) { header('Location: /home.php'); exit; }
    $err = $res['msg'];
}
$ref = htmlspecialchars($_GET['ref'] ?? '');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — GameWallet</title>
<link rel="stylesheet" href="/public/css/stake.css">
<style>
body { padding-bottom: 0; }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">🎮 GameWallet</div>
    <div class="auth-sub">The #1 gaming reward platform</div>

    <?php if ($err): ?><div class="alert alert-err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <div class="alert alert-ok" id="reg-ok" style="display:none">Account created! Sign in below.</div>

    <div class="auth-tabs">
      <button class="auth-tab active" id="tab-login"    onclick="switchTab('login')">Sign In</button>
      <button class="auth-tab"        id="tab-register" onclick="switchTab('register')">Register</button>
    </div>

    <!-- LOGIN -->
    <form id="form-login" method="POST">
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input class="form-input" type="tel" name="phone" placeholder="+91xxxxxxxxxx" required autocomplete="tel">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" type="password" name="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary btn-full btn-lg mt-4" type="submit">Sign In</button>
    </form>

    <!-- REGISTER -->
    <form id="form-register" style="display:none" onsubmit="doRegister(event)">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input class="form-input" id="r-user" type="text" placeholder="cooluser" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input class="form-input" id="r-phone" type="tel" placeholder="+91xxxxxxxxxx" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" id="r-pass" type="password" placeholder="min 8 characters" required>
      </div>
      <div class="form-group">
        <label class="form-label">Referral Code <span style="color:var(--muted);text-transform:none;font-weight:400">(optional)</span></label>
        <input class="form-input" id="r-ref" type="text" placeholder="ABCD1234" value="<?= $ref ?>">
      </div>
      <button class="btn btn-primary btn-full btn-lg mt-4" type="submit" id="reg-btn">Create Account</button>
    </form>
  </div>
</div>

<script>
function switchTab(t) {
  document.getElementById('tab-login').classList.toggle('active', t==='login');
  document.getElementById('tab-register').classList.toggle('active', t==='register');
  document.getElementById('form-login').style.display    = t==='login' ? '' : 'none';
  document.getElementById('form-register').style.display = t==='register' ? '' : 'none';
}
async function doRegister(e) {
  e.preventDefault();
  const btn = document.getElementById('reg-btn');
  btn.textContent = 'Creating…'; btn.disabled = true;
  const r = await fetch('/api/register.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ username: document.getElementById('r-user').value, phone: document.getElementById('r-phone').value, password: document.getElementById('r-pass').value, referral_code: document.getElementById('r-ref').value })
  });
  const d = await r.json();
  if (d.ok) { document.getElementById('reg-ok').style.display=''; switchTab('login'); }
  else { const a=document.createElement('div'); a.className='alert alert-err'; a.textContent=d.msg; document.getElementById('form-register').prepend(a); }
  btn.textContent='Create Account'; btn.disabled=false;
}
</script>
</body>
</html>
