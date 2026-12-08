<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

if (admin_logged_in()) { header('Location: dashboard.php'); exit; }

$company = setting('company_name', 'U code');
$sent = false;
$error = '';

// Recipient is always the registered mailbox configured under Admin → SMTP.
$cfg = smtp_config_from_settings();
$recipient = trim((string)($cfg['from_email'] ?? '')) ?: trim((string)($cfg['username'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } else {
        $db = get_db();
        $admin = $db->query('SELECT id, email FROM admins ORDER BY id ASC LIMIT 1')->fetch();
        $to = $recipient ?: (string)($admin['email'] ?? '');
        if ($admin && $to !== '') {
            $raw = bin2hex(random_bytes(32));
            $now = time();
            $db->prepare('UPDATE admin_password_reset_tokens SET used_at = :n WHERE admin_id = :a AND used_at IS NULL')
               ->execute([':n' => $now, ':a' => $admin['id']]);
            $db->prepare('INSERT INTO admin_password_reset_tokens (admin_id, token_hash, expires_at, used_at, created_at, request_ip)
                          VALUES (:a, :h, :e, NULL, :c, :ip)')
               ->execute([
                   ':a' => $admin['id'], ':h' => hash('sha256', $raw),
                   ':e' => $now + 3600, ':c' => $now, ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
               ]);

            $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/forgot.php')), '/');
            $url = $scheme . '://' . $host . $dir . '/reset.php?token=' . $raw;

            $safeUrl = e($url);
            $html = '<div style="max-width:520px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
                . '<div style="background:#0f172a;color:#fff;padding:16px 22px;border-radius:12px 12px 0 0;font-size:17px;font-weight:bold;">' . e($company) . ' — Admin account recovery</div>'
                . '<div style="border:1px solid #e5e7eb;border-top:0;border-radius:0 0 12px 12px;padding:22px;">'
                . '<p style="margin:0 0 12px;">A recovery request was made for your ' . e($company) . ' admin account.</p>'
                . '<p style="margin:0 0 16px;color:#475569;">Click below to set a new <b>username</b> and <b>password</b>.</p>'
                . '<p style="margin:0 0 18px;"><a href="' . $safeUrl . '" style="display:inline-block;background:#4f46e5;color:#fff;text-decoration:none;padding:12px 20px;border-radius:10px;font-weight:bold;">Reset username &amp; password</a></p>'
                . '<p style="margin:0;color:#94a3b8;font-size:12.5px;">This link expires in 1 hour and can be used once. If you did not request this, you can safely ignore this email.</p>'
                . '</div></div>';

            $merr = '';
            $ok = smtp_send($cfg, $to, $company . ' — Reset your admin username & password', $html, $merr);
            if (!$ok) { error_log('Admin recovery email failed: ' . $merr); }
        }
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot password — <?= e($company) ?></title>
  <link rel="stylesheet" href="assets/admin.css">
  <?= favicon_link() ?>
</head>
<body class="ad-login-body">
  <main class="ad-login-card" data-testid="admin-forgot-card">
    <div class="ad-login-brand" style="justify-content:center;"><span class="ad-logo"><?= e(brand_initial()) ?></span></div>
    <h1 style="text-align:center;">Recover your account</h1>
    <?php if ($sent): ?>
      <div class="ad-toast" data-testid="admin-forgot-sent">A recovery link has been sent to your registered email<?= $recipient ? ' (' . e($recipient) . ')' : '' ?>. Open it to set a new username &amp; password. Check spam too.</div>
      <p class="ad-forgot-row" style="text-align:center;margin-top:16px;"><a href="login.php" data-testid="back-to-admin-login">← Back to sign in</a></p>
    <?php else: ?>
      <p style="color:#64748b;font-size:13.5px;margin:0 0 14px;">Forgot your username or password? We'll email a secure link to your registered address<?= $recipient ? ' <b>' . e($recipient) . '</b>' : '' ?> where you can reset <b>both</b>.</p>
      <?php if ($error): ?><div class="ad-alert" data-testid="admin-forgot-error"><?= e($error) ?></div><?php endif; ?>
      <?php if (!$recipient): ?><div class="ad-alert">No email is configured under Admin → SMTP yet, so a recovery link can't be sent. Set one up first.</div><?php endif; ?>
      <form method="post" data-testid="admin-forgot-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="ad-btn" data-testid="admin-forgot-button" style="width:100%;">Email me a recovery link</button>
      </form>
      <p class="ad-forgot-row" style="text-align:center;margin-top:14px;"><a href="login.php" data-testid="back-to-admin-login">← Back to sign in</a></p>
    <?php endif; ?>
  </main>
  <style>
    .ad-forgot-row a { color:#4f46e5; text-decoration:none; font-weight:600; font-size:13.5px; }
    .ad-forgot-row a:hover { text-decoration:underline; }
  </style>
</body>
</html>
