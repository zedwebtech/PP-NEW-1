<?php
require_once __DIR__ . '/auth.php';

if (agent_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } elseif (agent_login($_POST['email'] ?? '', $_POST['password'] ?? '')) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password (or your account is disabled).';
    }
}
$company = setting('company_name', 'U code');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agent Login — <?= e($company) ?></title>
  <link rel="stylesheet" href="../admin/assets/admin.css">
  <?= favicon_link() ?>
</head>
<body class="ad-login-body">
  <main class="ad-login-card" data-testid="agent-login-card">
    <div class="ad-login-brand"><span class="ad-logo"><?= e(brand_initial()) ?></span> <?= e($company) ?> — Agent</div>
    <h1>Agent sign in</h1>
    <?php if ($error): ?><div class="ad-alert" data-testid="agent-login-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" data-testid="agent-login-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Email</label>
      <input type="email" name="email" placeholder="you@company.com" data-testid="agent-login-email" required autofocus>
      <label>Password</label>
      <input type="password" name="password" placeholder="Password" data-testid="agent-login-password" required>
      <button type="submit" class="ad-btn" data-testid="agent-login-button">Sign in</button>
    </form>
  </main>
</body>
</html>
