<?php
require_once __DIR__ . '/../includes/auth.php';
if (auth_admin()) { header('Location: /admin/'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = admin_login($_POST['username'] ?? '', $_POST['password'] ?? '');
    if ($res['ok']) { header('Location: /admin/'); exit; }
    $err = $res['msg'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<style>
  :root { --bg:#0f1117; --surface:#1a1d27; --border:#2a2d3e; --accent:#4f8ef7; --text:#e2e8f0; --red:#ef4444; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { background:var(--bg); color:var(--text); font-family:'DM Mono',monospace; display:flex; align-items:center; justify-content:center; min-height:100vh; }
  .box { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:40px 36px; width:360px; }
  h1 { font-size:20px; margin-bottom:6px; color:var(--accent); }
  p { font-size:12px; color:#64748b; margin-bottom:28px; }
  label { font-size:11px; text-transform:uppercase; letter-spacing:.5px; color:#64748b; display:block; margin-bottom:6px; }
  input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); padding:10px 14px; border-radius:8px; font-family:inherit; font-size:14px; margin-bottom:16px; }
  input:focus { outline:none; border-color:var(--accent); }
  button { width:100%; background:var(--accent); color:#fff; border:none; padding:12px; border-radius:8px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; margin-top:4px; }
  button:hover { opacity:.9; }
  .err { background:rgba(239,68,68,.1); border:1px solid var(--red); color:var(--red); padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:16px; }
</style>
</head>
<body>
<div class="box">
  <h1>⬡ WalletAdmin</h1>
  <p>Secure admin access only</p>
  <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
  <form method="POST">
    <label>Username</label>
    <input type="text" name="username" autocomplete="off" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <button type="submit">Sign In →</button>
  </form>
</div>
</body>
</html>
