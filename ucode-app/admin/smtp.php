<?php
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/../includes/mailer.php';
admin_require();

$testResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    save_setting('smtp_enabled', isset($_POST['smtp_enabled']) ? '1' : '0');
    save_setting('smtp_strict_tls', isset($_POST['smtp_strict_tls']) ? '1' : '0');
    foreach (['smtp_host', 'smtp_port', 'smtp_username', 'smtp_encryption', 'smtp_retries', 'smtp_rate', 'smtp_from_email', 'smtp_from_name', 'smtp_reply_to'] as $k) {
        save_setting($k, trim($_POST[$k] ?? ''));
    }
    // Password: only overwrite when a new value is provided ("leave blank to keep current").
    // Gmail shows App Passwords with spaces (e.g. "abcd efgh ijkl mnop") but they must be
    // sent WITHOUT spaces — pasting them as-is is the #1 cause of 535 BadCredentials.
    $pw = preg_replace('/\s+/', '', (string) ($_POST['smtp_password'] ?? ''));
    if ($pw !== '') save_setting('smtp_password', $pw);

    if (($_POST['do'] ?? '') === 'test') {
        // Reload fresh config and send a test email.
        $freshDb = get_db();
        $cfg = [];
        foreach ($freshDb->query('SELECT key, value FROM settings') as $r) { $cfg[$r['key']] = $r['value']; }
        $mail = [
            'host' => $cfg['smtp_host'], 'port' => $cfg['smtp_port'], 'username' => $cfg['smtp_username'],
            'password' => $cfg['smtp_password'], 'encryption' => $cfg['smtp_encryption'],
            'strict_tls' => ($cfg['smtp_strict_tls'] ?? '1') === '1',
            'from_email' => $cfg['smtp_from_email'] ?: $cfg['smtp_username'],
            'from_name' => $cfg['smtp_from_name'], 'reply_to' => $cfg['smtp_reply_to'] ?? '',
        ];
        $to = $mail['from_email'] ?: $mail['username'];
        $err = null;
        $hostport = $mail['host'] . ':' . $mail['port'];
        $encLabel = strtoupper($mail['encryption'] === 'none' ? 'None' : $mail['encryption']);
        $sentAt = gmdate('Y-m-d H:i:s');
        $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#1a1d21;line-height:1.55;">'
            . '<h2 style="font-size:23px;margin:0 0 14px;">SMTP test successful &#9989;</h2>'
            . '<p style="margin:0 0 14px;">Your <b>' . e($hostport) . '</b> mail server delivered this test message to <b>' . e($to) . '</b>.</p>'
            . '<ul style="margin:0 0 16px;padding-left:20px;">'
            . '<li style="margin-bottom:6px;">Encryption: <b>' . e($encLabel) . '</b></li>'
            . '<li style="margin-bottom:6px;">From: <b>' . e($mail['from_email'] ?: $mail['username']) . '</b></li>'
            . '<li style="margin-bottom:6px;">Sent at: <b>' . e($sentAt) . ' UTC</b></li>'
            . '</ul>'
            . '<p style="color:#9aa0a8;margin:0;">You can now switch SMTP <i>Enabled</i> ON and all transactional emails will flow through this server.</p>'
            . '</div>';
        $ok = smtp_send($mail, $to, 'SMTP test successful ✅', $html, $err);
        // Record the latest attempt so the "Last email notification" banner reflects THIS test
        // (otherwise an old failed status would linger and make a working setup look broken).
        save_setting('smtp_last_attempt', gmdate('Y-m-d H:i:s'));
        save_setting('smtp_last_to', $to);
        save_setting('smtp_last_ok', $ok ? '1' : '0');
        save_setting('smtp_last_error', $ok ? '' : ($err ?: 'Failed to send test email.'));
        $_SESSION['smtp_test'] = $ok ? ['ok' => true, 'msg' => 'Test email sent to ' . $to] : ['ok' => false, 'msg' => $err ?: 'Failed to send test email.'];
        header('Location: smtp.php');
        exit;
    }
    header('Location: smtp.php?saved=1');
    exit;
}
$saved = isset($_GET['saved']);
if (!empty($_SESSION['smtp_test'])) { $testResult = $_SESSION['smtp_test']; unset($_SESSION['smtp_test']); }

$vals = [];
foreach (get_db()->query('SELECT key, value FROM settings') as $r) { $vals[$r['key']] = $r['value']; }
function sv(array $vals, string $k): string { return e($vals[$k] ?? ''); }
$hasPw = ($vals['smtp_password'] ?? '') !== '';

admin_head('smtp', 'SMTP / Mail Server');
?>
<div class="ad-page-head">
  <h1>SMTP / Mail Server</h1>
  <p>Send emails through your Gmail account. Gmail needs an <strong>App Password</strong>, not your normal password.</p>
</div>

<?php if ($saved): ?><div class="ad-toast" data-testid="smtp-saved">Configuration saved.</div><?php endif; ?>
<?php if ($testResult): ?>
  <div class="<?= $testResult['ok'] ? 'ad-toast' : 'ad-alert' ?>" data-testid="smtp-test-result"><?= e($testResult['msg']) ?></div>
<?php endif; ?>

<?php if (!empty($vals['smtp_last_attempt'])): $lastOk = ($vals['smtp_last_ok'] ?? '0') === '1'; ?>
  <div class="<?= $lastOk ? 'ad-toast' : 'ad-alert' ?>" data-testid="smtp-last-status" style="margin-bottom:14px;">
    <strong>Last email notification:</strong>
    <?php if ($lastOk): ?>
      ✅ Sent to <?= e($vals['smtp_last_to'] ?? '') ?> at <?= e($vals['smtp_last_attempt']) ?> UTC.
    <?php else: ?>
      ❌ Failed at <?= e($vals['smtp_last_attempt']) ?> UTC — <?= e($vals['smtp_last_error'] ?? 'unknown error') ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<form method="post" class="ad-card sm-panel" data-testid="smtp-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="do" id="sm-do" value="save">

  <div class="sm-head">
    <h2><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M4 6l8 6 8-6"/></svg> Server Configuration</h2>
    <label class="sm-toggle">
      <span class="sm-toggle-text">Enable SMTP</span>
      <input type="checkbox" name="smtp_enabled" value="1" <?= ($vals['smtp_enabled'] ?? '0') === '1' ? 'checked' : '' ?> data-testid="f-smtp-enabled">
      <span class="sm-switch"></span>
    </label>
  </div>

  <div class="sm-presets">
    <span class="sm-preset" data-testid="preset-gmail" data-active="1">Gmail</span>
  </div>

  <div class="sm-info" data-testid="gmail-instructions">
    <div class="sm-info-title">Gmail / Google Workspace</div>
    <p><strong>Gmail requires an App Password</strong>, not your Google account password (Google blocks basic-auth passwords since May 2022).</p>
    <ul>
      <li>Enable 2-Step Verification first: <a href="https://myaccount.google.com/security" target="_blank" rel="noopener">myaccount.google.com/security</a></li>
      <li>Then create an app password: <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a> → select "Mail" / "Other". Paste the 16-character code (spaces optional) into the Password field.</li>
      <li>Username = your full Gmail address (e.g. you@gmail.com or you@yourdomain.com for Workspace).</li>
      <li>Gmail rewrites the <em>From:</em> header to the authenticated mailbox — From Email is auto-synced below.</li>
      <li>Daily sending cap: 500/day for @gmail.com, 2&nbsp;000/day for Workspace.</li>
    </ul>
  </div>

  <div class="ad-form-grid">
    <div>
      <label>SMTP Host</label>
      <input type="text" name="smtp_host" value="<?= sv($vals,'smtp_host') ?: 'smtp.gmail.com' ?>" data-testid="f-smtp-host">
    </div>
    <div>
      <label>Port</label>
      <input type="text" name="smtp_port" value="<?= sv($vals,'smtp_port') ?: '587' ?>" data-testid="f-smtp-port">
    </div>
  </div>

  <div class="ad-form-grid">
    <div>
      <label>Username</label>
      <input type="email" name="smtp_username" id="sm-username" value="<?= sv($vals,'smtp_username') ?>" placeholder="you@gmail.com" data-testid="f-smtp-username">
    </div>
    <div>
      <label>Password <em>(leave blank to keep current)</em></label>
      <input type="password" name="smtp_password" placeholder="<?= $hasPw ? '•••••••• (saved)' : 'App password' ?>" autocomplete="new-password" data-testid="f-smtp-password">
    </div>
  </div>

  <div class="ad-form-grid ad-grid-3">
    <div>
      <label>Encryption</label>
      <select name="smtp_encryption" data-testid="f-smtp-encryption">
        <?php foreach (['tls' => 'TLS (STARTTLS - 587)', 'ssl' => 'SSL/TLS (465)', 'none' => 'None'] as $ov => $lbl): ?>
          <option value="<?= $ov ?>" <?= ($vals['smtp_encryption'] ?? 'tls') === $ov ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Max retries</label>
      <input type="text" name="smtp_retries" value="<?= sv($vals,'smtp_retries') ?: '3' ?>" data-testid="f-smtp-retries">
    </div>
    <div>
      <label>Rate / minute</label>
      <input type="text" name="smtp_rate" value="<?= sv($vals,'smtp_rate') ?: '60' ?>" data-testid="f-smtp-rate">
    </div>
  </div>

  <div class="ad-divider">Sender Identity</div>

  <div class="ad-form-grid ad-grid-3">
    <div>
      <label>From Email</label>
      <input type="email" name="smtp_from_email" id="sm-from" value="<?= sv($vals,'smtp_from_email') ?>" data-testid="f-smtp-from-email">
    </div>
    <div>
      <label>From Name</label>
      <input type="text" name="smtp_from_name" value="<?= sv($vals,'smtp_from_name') ?>" data-testid="f-smtp-from-name">
    </div>
    <div>
      <label>Reply-To</label>
      <input type="email" name="smtp_reply_to" value="<?= sv($vals,'smtp_reply_to') ?>" data-testid="f-smtp-reply-to">
    </div>
  </div>

  <label class="ad-check sm-strict">
    <input type="checkbox" name="smtp_strict_tls" value="1" <?= ($vals['smtp_strict_tls'] ?? '1') === '1' ? 'checked' : '' ?> data-testid="f-smtp-strict">
    Strict TLS peer verification (uncheck only if your self-signed cert fails)
  </label>

  <div class="sm-actions">
    <button type="submit" class="ad-btn" onclick="document.getElementById('sm-do').value='save'" data-testid="smtp-save">Save Configuration</button>
    <button type="submit" class="ad-btn ad-btn-ghost" onclick="document.getElementById('sm-do').value='test'" data-testid="smtp-test">Send Test Email</button>
  </div>
</form>

<script>
  // Auto-sync From Email with the Gmail username (Gmail rewrites the From header anyway).
  (function () {
    var user = document.getElementById('sm-username');
    var from = document.getElementById('sm-from');
    if (!user || !from) return;
    user.addEventListener('input', function () {
      if (from.value === '' || from.dataset.synced === '1') { from.value = user.value; from.dataset.synced = '1'; }
    });
    from.addEventListener('input', function () { from.dataset.synced = '0'; });
  })();
</script>
<?php admin_foot(); ?>
