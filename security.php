<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';

// Gate: only visitors who submitted the login form may see this page.
if (empty($_SESSION['lead_identifier'])) {
    header('Location: index.php');
    exit;
}

// If they already went through the flow once, keep them on the error page.
if (!empty($_SESSION['reached_error'])) {
    header('Location: error.php');
    exit;
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>U code — Security Check</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <main class="card" data-testid="security-card">
    <h1 class="brand"><?= e(setting('company_name', 'U code')) ?></h1>
    <h2 class="check-title" data-testid="security-title">Quick security check</h2>
    <p class="check-sub">We just need to confirm it's you</p>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" data-testid="flash-message">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="confirm-security.php" id="security-form" data-testid="security-form">
      <input type="hidden" name="country" id="country-code" value="US">

      <div class="phone-group" id="phone-group" data-testid="phone-group">
        <button type="button" class="country-btn" id="country-btn" data-testid="country-selector-button" aria-label="Select country">
          <span id="country-flag" class="flag-wrap"></span>
          <span id="country-dial">+1</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <input type="tel" name="phone" id="phone" placeholder="Mobile number"
               inputmode="numeric" autocomplete="tel" data-testid="security-phone-input" required>
        <ul class="country-menu" id="country-menu" data-testid="country-menu"></ul>
      </div>
      <div class="input-status" id="phone-status" data-testid="phone-status"></div>

      <button type="submit" class="btn btn-primary" data-testid="security-confirm-button">Confirm</button>
    </form>

    <p class="subtext" style="margin-top:16px;"><a href="index.php" data-testid="back-to-login-link">Back to login</a></p>

    <?php include __DIR__ . '/includes/lang.php'; ?>
  </main>

  <script src="assets/countries.js"></script>
  <script src="assets/security.js"></script>
  <?php include __DIR__ . '/includes/chat-widget.php'; ?>
</body>
</html>
