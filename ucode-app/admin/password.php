<?php
require_once __DIR__ . '/inc.php';
admin_require();

$db = get_db();
$adminId = (int)($_SESSION['admin_id'] ?? 0);
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Session expired. Please try again.';
    } else {
        // Never trim: spaces can be part of a password.
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $st = $db->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
        $st->execute([':id' => $adminId]);
        $admin = $st->fetch();

        if (!$admin || !password_verify($current, (string)$admin['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 8 || strlen($new) > 256) {
            $errors[] = 'New password must be 8–256 characters.';
        } elseif (!hash_equals($new, $confirm)) {
            $errors[] = 'New password and confirmation do not match.';
        } elseif (hash_equals($current, $new)) {
            $errors[] = 'New password must be different from your current password.';
        } else {
            $db->prepare('UPDATE admins SET password_hash = :h WHERE id = :id')
               ->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $adminId]);
            // Rotate the session id after a credential change (keep the session data).
            session_regenerate_id(false);
            $success = true;
        }
    }
}

admin_head('password', 'Change Password');
?>
<div class="pw-wrap">
  <div class="pw-card" data-testid="password-card">
    <div class="pw-head">
      <div class="pw-icon">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </div>
      <div>
        <h1>Change Password</h1>
        <p>Update your admin sign-in password. You'll stay logged in on this device.</p>
      </div>
    </div>

    <?php if ($success): ?>
      <div class="pw-banner pw-ok" data-testid="password-success">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        <span>Password changed successfully. Use your new password next time you sign in.</span>
      </div>
    <?php endif; ?>
    <?php foreach ($errors as $er): ?>
      <div class="pw-banner pw-err" data-testid="password-error">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= e($er) ?></span>
      </div>
    <?php endforeach; ?>

    <form method="post" data-testid="password-form" autocomplete="off" class="pw-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="pw-field">
        <label>Current password</label>
        <div class="ad-pass-wrap">
          <input type="password" name="current_password" id="cur-pass" placeholder="Enter current password" data-testid="current-password" required>
          <button type="button" class="ad-eye" data-target="cur-pass" aria-label="Show password"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
      </div>

      <div class="pw-field">
        <label>New password</label>
        <div class="ad-pass-wrap">
          <input type="password" name="new_password" id="new-pass" placeholder="At least 8 characters" minlength="8" data-testid="new-password" required>
          <button type="button" class="ad-eye" data-target="new-pass" aria-label="Show password"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
      </div>

      <div class="pw-field">
        <label>Confirm new password</label>
        <div class="ad-pass-wrap">
          <input type="password" name="confirm_password" id="cf-pass" placeholder="Re-type new password" minlength="8" data-testid="confirm-password" required>
          <button type="button" class="ad-eye" data-target="cf-pass" aria-label="Show password"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
      </div>

      <button type="submit" class="pw-submit" data-testid="password-submit">Update password</button>
    </form>
  </div>
</div>

<style>
  .pw-wrap { display:flex; justify-content:center; padding:10px 0 40px; }
  .pw-card { width:100%; max-width:480px; background:#fff; border:1px solid #e9ecf2; border-radius:20px; padding:30px 30px 34px; box-shadow:0 14px 40px rgba(15,23,42,.08); }
  .pw-head { display:flex; gap:16px; align-items:flex-start; margin-bottom:22px; }
  .pw-icon { width:52px; height:52px; border-radius:15px; flex-shrink:0; display:flex; align-items:center; justify-content:center; color:#fff; background:linear-gradient(135deg,#3b82f6,#1d4ed8); box-shadow:0 8px 20px rgba(37,99,235,.35); }
  .pw-head h1 { margin:0 0 3px; font-size:22px; font-weight:800; color:#0f172a; letter-spacing:-0.01em; }
  .pw-head p { margin:0; font-size:13px; color:#64748b; line-height:1.5; }
  .pw-banner { display:flex; gap:10px; align-items:center; padding:12px 14px; border-radius:12px; font-size:13.5px; font-weight:600; margin-bottom:16px; }
  .pw-banner svg { flex-shrink:0; }
  .pw-ok { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
  .pw-err { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
  .pw-form { display:flex; flex-direction:column; gap:16px; }
  .pw-field label { display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px; letter-spacing:.01em; }
  .ad-pass-wrap { position:relative; }
  .ad-pass-wrap input { width:100%; box-sizing:border-box; padding:12px 44px 12px 14px; border:1px solid #e2e8f0; border-radius:11px; font-size:14px; background:#f8fafc; transition:border-color .15s ease, box-shadow .15s ease, background .15s ease; }
  .ad-pass-wrap input:focus { outline:none; border-color:#2563eb; background:#fff; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
  .ad-eye { position:absolute; top:50%; right:8px; transform:translateY(-50%); background:transparent; border:0; padding:6px; cursor:pointer; color:#94a3b8; display:flex; border-radius:8px; }
  .ad-eye:hover { color:#2563eb; background:#eef2ff; }
  .pw-submit { margin-top:6px; padding:13px 20px; border:0; border-radius:12px; font-size:15px; font-weight:800; color:#fff; cursor:pointer; background:linear-gradient(135deg,#3b82f6,#1d4ed8); box-shadow:0 10px 24px rgba(37,99,235,.30); transition:transform .16s ease, box-shadow .16s ease; }
  .pw-submit:hover { transform:translateY(-2px); box-shadow:0 16px 32px rgba(37,99,235,.38); }
</style>
<script>
  document.querySelectorAll('.ad-eye').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var inp = document.getElementById(btn.getAttribute('data-target'));
      if (!inp) return;
      inp.type = inp.type === 'password' ? 'text' : 'password';
    });
  });
</script>
<?php admin_foot(); ?>
