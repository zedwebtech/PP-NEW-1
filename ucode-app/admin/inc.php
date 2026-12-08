<?php
require_once __DIR__ . '/auth.php';

function admin_head(string $active, string $title): void
{
    $company = setting('company_name', 'U code');
    // Baseline ids for the client-side new-chat poll. Any inbound customer
    // activity above these ids after page load triggers the beep + toast.
    $db = get_db();
    $baselineMsg = (int)($db->query(
        "SELECT COALESCE(MAX(m.id),0) FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE m.sender='customer' AND COALESCE(c.source,'chat')='chat'"
    )->fetchColumn());
    $baselineConv = (int)($db->query(
        "SELECT COALESCE(MAX(id),0) FROM conversations WHERE COALESCE(source,'chat')='chat'"
    )->fetchColumn());
    $baselineLead = (int)($db->query("SELECT COALESCE(MAX(id),0) FROM leads")->fetchColumn());
    // Persistent unread counts for the sidebar badges (cleared when that section is opened).
    $seenChatNav = (int) setting('nav_seen_chat', '0');
    $seenLeadNav = (int) setting('nav_seen_lead', '0');
    $navBadges = [
        'conversations' => (int)$db->query("SELECT COUNT(*) FROM conversations WHERE COALESCE(source,'chat')='chat' AND id > " . $seenChatNav)->fetchColumn(),
        'leads'         => (int)$db->query("SELECT COUNT(*) FROM leads WHERE id > " . $seenLeadNav)->fetchColumn(),
    ];
    $nav = [
        'dashboard'     => ['Dashboard', 'dashboard.php', 'M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z'],
        'conversations' => ['Chat', 'conversations.php', 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'],
        'leads'         => ['Leads', 'leads.php', 'M20 6L9 17l-5-5M3 3h4M3 8h4M3 13h2'],
        'agents'        => ['Agents', 'agents.php', 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
        'company'       => ['Company Info', 'company.php', 'M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01M15 17h.01'],
        'smtp'          => ['SMTP / Mail Server', 'smtp.php', 'M4 4h16v16H4zM4 6l8 6 8-6'],
        'backup'        => ['Backup', 'backup.php', 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3'],
        'downloads'     => ['App Downloads', 'downloads.php', 'M4 4h16v12H4zM8 20h8M12 16v4M9 9l3 3 3-3M12 4v8'],
        'password'      => ['Change Password', 'password.php', 'M19 11H5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2zM7 11V7a5 5 0 0 1 10 0v4'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — <?= e($company) ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
  <?= favicon_link() ?>
  <style>
    .ad-nav-item { display:flex; align-items:center; }
    .ad-nav-badge { margin-left:auto; background:#ef4444; color:#fff; font-size:11px; font-weight:800; min-width:19px; height:19px; padding:0 5px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; line-height:1; box-shadow:0 2px 6px rgba(239,68,68,.45); }
    .ad-nav-badge[hidden] { display:none; }
    .ad-nav-group-toggle { width:100%; border:0; background:transparent; cursor:pointer; font:inherit; font-size:14.5px; font-weight:600; text-align:left; color:var(--ad-sidebar-text); }
    .ad-nav-group-toggle:hover { background:rgba(255,255,255,.06); color:#e7eaf3; }
    .ad-nav-group-toggle.open { color:#fff; background:rgba(255,255,255,.05); font-weight:700; }
    .ad-nav-caret { margin-left:auto; width:16px !important; height:16px !important; transition:transform .22s ease; flex-shrink:0; }
    .ad-nav-group-toggle.open .ad-nav-caret { transform:rotate(180deg); }
    .ad-nav-sub { display:flex; flex-direction:column; gap:3px; overflow:hidden; max-height:0; opacity:0; transition:max-height .28s ease, opacity .2s ease; padding-left:12px; margin-left:11px; border-left:2px solid rgba(255,255,255,.10); }
    .ad-nav-sub.open { max-height:440px; opacity:1; margin-top:4px; }
    .ad-nav-subitem { font-size:14px; }
  </style>
</head>
<body>
  <div class="ad-shell">
    <aside class="ad-side">
      <div class="ad-brand">
        <span class="ad-logo"><?= e(brand_initial()) ?></span>
        <span class="ad-brand-name"><?= e($company) ?></span>
      </div>
      <nav class="ad-nav">
        <?php
        $navTop = ['dashboard', 'conversations', 'leads'];
        $navSettings = ['agents', 'company', 'smtp', 'backup', 'downloads', 'password'];
        $settingsOpen = in_array($active, $navSettings, true);
        ?>
        <?php foreach ($navTop as $key): $item = $nav[$key]; ?>
          <a href="<?= $item[1] ?>" class="ad-nav-item <?= $active === $key ? 'active' : '' ?>" data-testid="nav-<?= $key ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $item[2] ?>"/></svg>
            <span><?= e($item[0]) ?></span>
            <?php $bc = $navBadges[$key] ?? 0; ?>
            <span class="ad-nav-badge" data-nav-badge="<?= $key ?>" data-testid="nav-badge-<?= $key ?>" <?= $bc > 0 ? '' : 'hidden' ?>><?= $bc > 9 ? '9+' : $bc ?></span>
          </a>
        <?php endforeach; ?>

        <button type="button" class="ad-nav-item ad-nav-group-toggle <?= $settingsOpen ? 'open' : '' ?>" id="ad-settings-toggle" data-testid="nav-settings" aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>" aria-controls="ad-settings-sub">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>Settings</span>
          <svg class="ad-nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="ad-nav-sub <?= $settingsOpen ? 'open' : '' ?>" id="ad-settings-sub" data-testid="nav-settings-sub">
          <?php foreach ($navSettings as $key): $item = $nav[$key]; ?>
            <a href="<?= $item[1] ?>" class="ad-nav-item ad-nav-subitem <?= $active === $key ? 'active' : '' ?>" data-testid="nav-<?= $key ?>">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $item[2] ?>"/></svg>
              <span><?= e($item[0]) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </nav>
      <a href="logout.php" class="ad-logout" data-testid="admin-logout">Log out</a>
    </aside>
    <main class="ad-main">
      <div id="ad-notify-toast" data-testid="chat-notify-toast" role="status" aria-live="polite" style="
        display:none;position:fixed;top:20px;right:20px;z-index:9999;min-width:280px;max-width:360px;
        background:#0f172a;color:#fff;padding:14px 16px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,0.25);
        border-left:4px solid #22c55e;font-family:Arial,Helvetica,sans-serif;font-size:14px;">
        <div style="display:flex;gap:10px;align-items:flex-start;">
          <span style="font-size:20px;line-height:1;">&#128276;</span>
          <div style="flex:1;">
            <div style="font-weight:700;margin-bottom:2px;" id="ad-notify-title">New chat</div>
            <div style="color:#cbd5e1;font-size:13px;" id="ad-notify-body">A visitor just started a chat.</div>
            <div style="margin-top:8px;display:flex;gap:8px;">
              <a href="conversations.php" id="ad-notify-open" data-testid="chat-notify-open"
                 style="color:#38bdf8;text-decoration:none;font-weight:600;">Open chats</a>
              <button type="button" id="ad-notify-close" data-testid="chat-notify-close"
                 style="margin-left:auto;background:transparent;border:0;color:#94a3b8;cursor:pointer;">Dismiss</button>
            </div>
          </div>
        </div>
      </div>
      <script>
      (function () {
        var sinceMsg  = <?= (int)$baselineMsg ?>;
        var sinceConv = <?= (int)$baselineConv ?>;
        var sinceLead = <?= (int)$baselineLead ?>;
        var toast = document.getElementById('ad-notify-toast');
        var titleEl = document.getElementById('ad-notify-title');
        var bodyEl  = document.getElementById('ad-notify-body');
        var openBtn = document.getElementById('ad-notify-open');
        var closeBtn = document.getElementById('ad-notify-close');
        var audioCtx = null;
        var soundOn = true;
        try { soundOn = (localStorage.getItem('adNotifySound') || '1') === '1'; } catch (e) {}

        function beep() {
          if (!soundOn) return;
          try {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            // Two short beeps for a clear "new chat" alert.
            [0, 0.18].forEach(function (delay) {
              var t = audioCtx.currentTime + delay;
              var osc = audioCtx.createOscillator();
              var gain = audioCtx.createGain();
              osc.type = 'sine';
              osc.frequency.setValueAtTime(880, t);
              gain.gain.setValueAtTime(0.0001, t);
              gain.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
              gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.14);
              osc.connect(gain).connect(audioCtx.destination);
              osc.start(t); osc.stop(t + 0.16);
            });
          } catch (e) { /* audio blocked — the toast still shows */ }
        }

        function showToast(title, body, href, label) {
          titleEl.textContent = title;
          bodyEl.textContent  = body;
          openBtn.href = href || 'conversations.php';
          openBtn.textContent = label || 'Open chats';
          toast.style.display = 'block';
          clearTimeout(showToast._t);
          showToast._t = setTimeout(function () { toast.style.display = 'none'; }, 12000);
        }

        closeBtn.addEventListener('click', function () { toast.style.display = 'none'; });

        // Unlock audio on the first user interaction (browser autoplay policy).
        function unlock() {
          try {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') audioCtx.resume();
          } catch (e) {}
          document.removeEventListener('click', unlock);
          document.removeEventListener('keydown', unlock);
        }
        document.addEventListener('click', unlock);
        document.addEventListener('keydown', unlock);

        function poll() {
          fetch('notifications.php?since_msg=' + sinceMsg + '&since_conv=' + sinceConv + '&since_lead=' + sinceLead, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
              if (!d || !d.ok) return;
              if (typeof d.unread_chat !== 'undefined') setNavBadge('conversations', d.unread_chat);
              if (typeof d.unread_lead !== 'undefined') setNavBadge('leads', d.unread_lead);
              var chatHit = (d.new_msg > 0) || (d.new_conv > 0);
              var leadHit = (d.new_lead > 0);
              if (chatHit) {
                var title = d.new_conv > 0 ? 'New chat started' : 'New chat message';
                var body  = d.preview
                  ? (d.preview.name + ': ' + d.preview.body)
                  : (d.new_conv + d.new_msg) + ' new update' + (((d.new_conv + d.new_msg) > 1) ? 's' : '');
                var cid = d.preview ? d.preview.cid : null;
                showToast(title, body, cid ? 'conversation.php?id=' + cid : 'conversations.php', 'Open chats');
                beep();
                flashTitle();
              } else if (leadHit) {
                var lp = d.lead_preview;
                var lbody = lp ? (lp.email + (lp.phone ? ' · ' + lp.phone : '')) : (d.new_lead + ' new lead' + (d.new_lead > 1 ? 's' : ''));
                showToast('New website lead', lbody, 'leads.php', 'Open leads');
                beep();
                flashTitle();
              }
              sinceMsg  = d.max_msg  || sinceMsg;
              sinceConv = d.max_conv || sinceConv;
              sinceLead = d.max_lead || sinceLead;
            })
            .catch(function () { /* ignore transient errors */ });
        }
        function flashTitle() {
          var origTitle = document.title;
          document.title = '(!) ' + origTitle;
          setTimeout(function () { document.title = origTitle; }, 8000);
        }
        function setNavBadge(key, n) {
          var b = document.querySelector('[data-nav-badge="' + key + '"]');
          if (!b) return;
          if (n > 0) { b.textContent = n > 9 ? '9+' : String(n); b.hidden = false; }
          else { b.hidden = true; }
        }
        setInterval(poll, 5000);
      })();
      </script>
      <script>
      (function () {
        var toggle = document.getElementById('ad-settings-toggle');
        var sub = document.getElementById('ad-settings-sub');
        if (!toggle || !sub) return;
        toggle.addEventListener('click', function () {
          var open = toggle.classList.toggle('open');
          sub.classList.toggle('open', open);
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      })();
      </script>
<?php
}

function admin_foot(): void
{
    ?>
    </main>
  </div>
</body>
</html>
<?php
}
