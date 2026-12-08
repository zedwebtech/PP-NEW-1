<?php
require_once __DIR__ . '/inc.php';
admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    foreach (['company_name', 'error_message', 'words_red', 'words_blue', 'welcome_message', 'chat_message', 'support_phone', 'chat_teaser', 'quick_replies'] as $k) {
        save_setting($k, trim($_POST[$k] ?? ''));
    }
    header('Location: company.php?saved=1');
    exit;
}
$saved = isset($_GET['saved']);

// Bypass the settings cache so we render fresh values after a save.
$vals = [];
foreach (get_db()->query('SELECT key, value FROM settings') as $r) { $vals[$r['key']] = $r['value']; }
function v(array $vals, string $k): string {
    $val = $vals[$k] ?? '';
    if ($val === '') { $d = message_defaults(); $val = $d[$k] ?? ''; }
    return e($val);
}

admin_head('company', 'Company Info');
?>
<div class="ad-page-head">
  <h1>Company Info</h1>
  <p>Edit your company name, chat messages and support phone number. The company name is shown on the website pages.</p>
</div>

<?php if ($saved): ?><div class="ad-toast" data-testid="company-saved">Saved successfully.</div><?php endif; ?>

<form method="post" class="ad-card ad-form" data-testid="company-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <label>Company name</label>
  <input type="text" name="company_name" value="<?= v($vals,'company_name') ?>" data-testid="f-company-name">
  <small>This name appears at the top of every website page.</small>

  <label>Error message <em>(shown on the third page)</em></label>
  <textarea name="error_message" rows="2" data-testid="f-error-message"><?= v($vals,'error_message') ?></textarea>

  <label>Words to show in <span style="color:#d43535;font-weight:800;">red</span> <em>(comma-separated — everything else stays black)</em></label>
  <input type="text" name="words_red" value="<?= v($vals,'words_red') ?>" data-testid="f-words-red">
  <small>Any of these words/phrases found in the error message above will appear in red &amp; bold.</small>

  <label>Words to show in <span style="color:#1e4fd6;font-weight:800;">blue</span> <em>(comma-separated — e.g. a phone number)</em></label>
  <input type="text" name="words_blue" value="<?= v($vals,'words_blue') ?>" data-testid="f-words-blue">
  <small>Any of these words/phrases found in the error message above will appear in blue &amp; bold.</small>

  <label>Welcome message <em>(shown first when a customer opens the chat)</em></label>
  <textarea name="welcome_message" rows="3" data-testid="f-welcome-message"><?= v($vals,'welcome_message') ?></textarea>

  <label>Chat message <em>(shown to the customer when they choose "Continue with the chat")</em></label>
  <textarea name="chat_message" rows="3" data-testid="f-chat-message"><?= v($vals,'chat_message') ?></textarea>

  <label>Support phone number</label>
  <input type="text" name="support_phone" value="<?= v($vals,'support_phone') ?>" data-testid="f-support-phone">

  <label>Chat teaser <em>(small pop-up shown above the chat button to invite visitors)</em></label>
  <input type="text" name="chat_teaser" value="<?= v($vals,'chat_teaser') ?>" data-testid="f-chat-teaser">
  <small>Leave blank to hide the teaser pop-up.</small>

  <label>Quick-reply topics <em>(comma-separated pills shown after the visitor submits the form)</em></label>
  <input type="text" name="quick_replies" value="<?= v($vals,'quick_replies') ?>" data-testid="f-quick-replies">
  <small>e.g. Payment issue, Refund, Login issue, Error login, Raise dispute</small>

  <div><button type="submit" class="ad-btn" data-testid="company-save">Save</button></div>
</form>
<?php admin_foot(); ?>
