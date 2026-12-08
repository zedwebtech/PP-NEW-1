<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_login();
$identifier = $_SESSION['identifier'] ?? 'User';
$initial = strtoupper(substr($identifier, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(setting('company_name', 'U code')) ?> — Dashboard</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?= favicon_link() ?>
</head>
<body>
  <main class="card dash-card" data-testid="dashboard-card">
    <div class="dash-avatar" data-testid="dashboard-avatar"><?= e($initial) ?></div>
    <h2>Welcome back 👋</h2>
    <p data-testid="dashboard-identifier">You are logged in as <strong><?= e($identifier) ?></strong></p>
    <a href="logout.php" class="btn btn-primary" style="display:flex;align-items:center;justify-content:center;text-decoration:none;" data-testid="logout-button">Log Out</a>
  </main>
</body>
</html>
