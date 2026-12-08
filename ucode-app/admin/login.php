<?php
require_once __DIR__ . '/auth.php';

if (admin_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } elseif (admin_login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
$company = setting('company_name', 'U code');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — <?= e($company) ?></title>
  <link rel="stylesheet" href="assets/admin.css">
  <?= favicon_link() ?>
</head>
<body class="ad-login-body">
  <main class="ad-login-card" data-testid="admin-login-card">
    <div class="ad-login-brand" style="justify-content:center;"><span class="ad-logo"><?= e(brand_initial()) ?></span></div>
    <h1 style="text-align:center;">Admin sign in</h1>
    <?php if ($error): ?><div class="ad-alert" data-testid="admin-login-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" data-testid="admin-login-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Username</label>
      <input type="text" name="username" placeholder="Username or email" data-testid="admin-email" required autofocus>
      <label>Password</label>
      <div class="ad-pass-wrap">
        <input type="password" name="password" id="ad-pass" placeholder="Password" data-testid="admin-password" required>
        <button type="button" class="ad-eye" id="ad-eye-btn" aria-label="Show password" data-testid="admin-password-toggle">
          <svg id="ad-eye-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
      <button type="submit" class="ad-btn" data-testid="admin-login-button">Sign in</button>
    </form>
    <p class="ad-forgot-row"><a href="forgot.php" data-testid="admin-forgot-link">Forgot username / password?</a></p>
  </main>
  <style>
    .ad-pass-wrap { position:relative; }
    .ad-pass-wrap input { width:100%; box-sizing:border-box; padding-right:44px; }
    .ad-eye { position:absolute; top:50%; right:8px; transform:translateY(-50%); background:transparent; border:0; padding:6px; cursor:pointer; color:#94a3b8; display:flex; }
    .ad-eye:hover { color:#334155; }
    .ad-forgot-row { text-align:center; margin-top:14px; font-size:13.5px; }
    .ad-forgot-row a { color:#4f46e5; text-decoration:none; font-weight:600; }
    .ad-forgot-row a:hover { text-decoration:underline; }
  </style>
  <script>
    (function () {
      var btn = document.getElementById('ad-eye-btn');
      var inp = document.getElementById('ad-pass');
      var icon = document.getElementById('ad-eye-icon');
      if (!btn || !inp) return;
      btn.addEventListener('click', function () {
        var show = inp.type === 'password';
        inp.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        icon.innerHTML = show
          ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-10-8-10-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
          : '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>';
      });
    })();
  </script>
</body>
</html>
