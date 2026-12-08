<?php
require_once __DIR__ . '/auth.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$company = setting('company_name', 'U code');
$raw = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$validFormat = (bool)preg_match('/\A[0-9a-f]{64}\z/', $raw);

$reset = false;
$error = '';
$success = '';
$row = null;
$currentUsername = '';
$usernameValue = '';

$db = get_db();
if ($validFormat) {
    $hash = hash('sha256', $raw);
    $st = $db->prepare('SELECT * FROM admin_password_reset_tokens WHERE token_hash = :h AND used_at IS NULL LIMIT 1');
    $st->execute([':h' => $hash]);
    $row = $st->fetch();
    if ($row && hash_equals((string)$row['token_hash'], $hash) && (int)$row['expires_at'] >= time()) {
        $reset = true;
        $ua = $db->prepare('SELECT email FROM admins WHERE id = :i LIMIT 1');
        $ua->execute([':i' => $row['admin_id']]);
        $currentUsername = (string)($ua->fetchColumn() ?: '');
        $usernameValue = $currentUsername;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } else {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $usernameValue = $username;
        $pw = (string)($_POST['password'] ?? '');
        $cf = (string)($_POST['password_confirm'] ?? '');

        if (strlen($username) < 3 || strlen($username) > 254) {
            $error = 'Username must be 3–254 characters.';
        } elseif (strlen($pw) < 8 || strlen($pw) > 256) {
            $error = 'Password must be 8–256 characters.';
        } elseif (!hash_equals($pw, $cf)) {
            $error = 'Passwords do not match.';
        } else {
            $dup = $db->prepare('SELECT id FROM admins WHERE lower(email) = :u AND id != :self LIMIT 1');
            $dup->execute([':u' => $username, ':self' => $row['admin_id']]);
            if ($dup->fetch()) $error = 'That username is already taken.';
        }

        if ($error === '') {
            $newHash = password_hash($pw, PASSWORD_DEFAULT);
            $now = time();
            // Atomic single-use consume: only the first request wins.
            $consume = $db->prepare('UPDATE admin_password_reset_tokens SET used_at = :n
                WHERE id = :id AND token_hash = :h AND used_at IS NULL AND expires_at >= :n');
            $consume->execute([':n' => $now, ':id' => $row['id'], ':h' => $hash]);
            if ($consume->rowCount() === 1) {
                $db->prepare('UPDATE admins SET email = :u, password_hash = :h WHERE id = :i')
                   ->execute([':u' => $username, ':h' => $newHash, ':i' => $row['admin_id']]);
                $reset = false;
                $success = 'Done! Sign in with your new username "' . e($username) . '" and new password.';
            } else {
                $error = 'This reset link is invalid or has expired.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset password — <?= e($company) ?></title>
  <link rel="stylesheet" href="assets/admin.css">
  <?= favicon_link() ?>
</head>
<body class="ad-login-body">
  <main class="ad-login-card" data-testid="admin-reset-card">
    <div class="ad-login-brand" style="justify-content:center;"><span class="ad-logo"><?= e(brand_initial()) ?></span></div>
    <h1 style="text-align:center;">Set username &amp; password</h1>

    <?php if ($success): ?>
      <div class="ad-toast" data-testid="admin-reset-success"><?= $success ?></div>
      <p class="ad-forgot-row" style="text-align:center;margin-top:16px;"><a href="login.php" data-testid="reset-to-login">Go to sign in →</a></p>
    <?php elseif ($reset): ?>
      <?php if ($error): ?><div class="ad-alert" data-testid="admin-reset-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="reset.php?token=<?= e(rawurlencode($raw)) ?>" data-testid="admin-reset-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>New username</label>
        <input type="text" name="username" placeholder="Username or email" value="<?= e($usernameValue) ?>" minlength="3" data-testid="admin-reset-username" required autofocus>
        <label>New password</label>
        <div class="ad-pass-wrap">
          <input type="password" name="password" id="ad-pass1" placeholder="At least 8 characters" minlength="8" data-testid="admin-reset-password" required>
          <button type="button" class="ad-eye" id="ad-eye-btn" aria-label="Show password" data-testid="admin-reset-toggle">
            <svg id="ad-eye-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <label>Confirm password</label>
        <input type="password" name="password_confirm" id="ad-pass2" placeholder="Re-type new password" minlength="8" data-testid="admin-reset-confirm" required>
        <button type="submit" class="ad-btn" data-testid="admin-reset-button">Save username &amp; password</button>
      </form>
    <?php else: ?>
      <div class="ad-alert" data-testid="admin-reset-invalid">This reset link is invalid, expired or already used. Please request a new one.</div>
      <p class="ad-forgot-row" style="text-align:center;margin-top:16px;"><a href="forgot.php" data-testid="reset-request-new">Request a new link</a></p>
    <?php endif; ?>
  </main>
  <style>
    .ad-pass-wrap { position:relative; }
    .ad-pass-wrap input { width:100%; box-sizing:border-box; padding-right:44px; }
    .ad-eye { position:absolute; top:50%; right:8px; transform:translateY(-50%); background:transparent; border:0; padding:6px; cursor:pointer; color:#94a3b8; display:flex; }
    .ad-eye:hover { color:#334155; }
    .ad-forgot-row a { color:#4f46e5; text-decoration:none; font-weight:600; font-size:13.5px; }
    .ad-forgot-row a:hover { text-decoration:underline; }
  </style>
  <script>
    (function () {
      var btn = document.getElementById('ad-eye-btn');
      var inp = document.getElementById('ad-pass1');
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
