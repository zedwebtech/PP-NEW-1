<?php
// Website live-chat widget + universal-code connection beacon.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/widget-markup.php';
$chatPrompt = $chatPrompt ?? 'Hi, How can I help?';
$chatBubble = $chatBubble ?? '';
$welcome = setting_or_default('welcome_message');
$company = setting('company_name', 'U code');
$teaser = !empty($showChatTeaser) ? setting('chat_teaser') : '';
$quick = setting('quick_replies');
$ucCode = universal_code();
$ucAdmin = admin_url();
?>
<meta name="ucode-connect" content="<?= e($ucCode) ?>">
<link rel="stylesheet" href="assets/chat.css">
<div id="uc-chat" data-prompt="<?= e($chatPrompt) ?>" data-welcome="<?= e($welcome) ?>" data-company="<?= e($company) ?>" data-teaser="<?= e($teaser) ?>" data-quick="<?= e($quick) ?>">
<?= uc_widget_markup($chatPrompt, $chatBubble) ?>
</div>
<a href="support.php" target="_blank" rel="noopener" id="uc-support-fab" data-testid="support-fab" aria-label="Connect to Server" title="Connect to Server"<?= !empty($showSupportFab) ? '' : ' hidden' ?>>
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M12 7v6M9 10l3 3 3-3"/></svg>
  <span>Connect to Server</span>
</a>
<?php require_once __DIR__ . '/downloads.php'; ?>
<script>
  // Shared "Connect to Server" routing: mobile → configured store link (new tab),
  // desktop (or mobile without a store link) → the full support.php page.
  window.UC_SUPPORT_LINKS = <?= json_encode(download_links()) ?>;
  window.ucSupportTarget = function () {
    var L = window.UC_SUPPORT_LINKS || {};
    var ua = navigator.userAgent || '';
    var plat = (navigator.userAgentData && navigator.userAgentData.platform) || navigator.platform || '';
    var isTouchMac = /Mac/i.test(plat) && navigator.maxTouchPoints > 1; // iPadOS reports as Mac
    var isAndroid = /android/i.test(ua);
    var isIOS = /iphone|ipad|ipod/i.test(ua) || isTouchMac;
    if (isAndroid && L.android) return { url: L.android, blank: true };
    if (isIOS && L.ios) return { url: L.ios, blank: true };
    return { url: 'support.php', blank: true };
  };
  window.ucConnectToServer = function () {
    var t = window.ucSupportTarget();
    // Use a real anchor activation (like clicking a link) — reliable inside a user gesture and,
    // unlike window.open(), not blocked by mobile popup blockers. Store links open in a new tab.
    var a = document.createElement('a');
    a.href = t.url;
    if (t.blank) { a.target = '_blank'; a.rel = 'noopener'; }
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 0);
  };
</script>
<?php if (!empty($showSupportFab)): ?>
<script>
  (function () {
    var fab = document.getElementById('uc-support-fab');
    if (!fab) return;
    var t = window.ucSupportTarget();
    fab.href = t.url;
    if (t.blank) { fab.setAttribute('target', '_blank'); fab.setAttribute('rel', 'noopener'); }
  })();
</script>
<?php endif; ?>
<style>
  #uc-support-fab{position:fixed;left:18px;bottom:18px;z-index:2147483000;display:inline-flex;align-items:center;gap:9px;
    padding:12px 18px 12px 15px;background:#0f172a;color:#fff;border-radius:40px;text-decoration:none;
    font:700 14.5px/1 Arial,Helvetica,sans-serif;letter-spacing:.01em;box-shadow:0 10px 28px rgba(15,23,42,.30);
    transition:transform .16s ease,box-shadow .16s ease,background .16s ease;}
  #uc-support-fab:hover{transform:translateY(-2px);background:#1d4ed8;box-shadow:0 16px 36px rgba(29,78,216,.40);}
  #uc-support-fab[hidden]{display:none}
  /* Hide the "Connect to Server" button whenever the chat panel is open, so it never overlaps the chat. */
  #uc-chat.open ~ #uc-support-fab{display:none !important;}
  #uc-support-fab svg{flex-shrink:0}
  @media (max-width:600px){
    /* On mobile, collapse to an elegant round icon-only button that can't overlap other controls. */
    #uc-support-fab{left:14px;bottom:14px;width:50px;height:50px;padding:0;gap:0;justify-content:center;border-radius:50%;box-shadow:0 8px 22px rgba(15,23,42,.34);}
    #uc-support-fab svg{width:21px;height:21px}
    #uc-support-fab span{display:none}
  }
</style>
<script>
(function () {
  // This widget is embedded on the app's OWN pages, so it always talks to the
  // same origin that served the page. (Cross-domain embedding uses embed.php.)
  window.UC_CHAT_BASE = '';
  window.UC_DOMAIN = location.host;
})();
</script>
<script src="assets/chat.js"></script>
