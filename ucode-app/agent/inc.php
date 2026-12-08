<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/assign.php';

function agent_head(string $active, string $title, array $agent): void
{
    $company = setting('company_name', 'U code');
    $db = get_db();
    $aid = (int)$agent['id'];

    // Heartbeat.
    agent_touch($db, $aid);

    // Baseline for the new-message poll (customer messages in this agent's chats).
    $bMsg = (int)$db->query("SELECT COALESCE(MAX(m.id),0) FROM messages m
        JOIN conversations c ON c.id = m.conversation_id
        WHERE m.sender='customer' AND c.assigned_agent_id = {$aid}")->fetchColumn();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — <?= e($company) ?> Agent</title>
  <link rel="stylesheet" href="../admin/assets/admin.css">
  <?= favicon_link() ?>
</head>
<body>
  <div class="ad-shell">
    <aside class="ad-side">
      <div class="ad-brand">
        <span class="ad-logo"><?= e(brand_initial()) ?></span>
        <span class="ad-brand-name"><?= e($company) ?></span>
      </div>
      <nav class="ad-nav">
        <a href="dashboard.php" class="ad-nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" data-testid="agent-nav-dashboard">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span>My Chats</span>
        </a>
      </nav>
      <div style="padding:14px 12px;margin-top:auto;color:#64748b;font-size:13px;">Signed in as<br><b style="color:#0f172a;"><?= e($agent['name']) ?></b></div>
      <a href="logout.php" class="ad-logout" data-testid="agent-logout">Log out</a>
    </aside>
    <main class="ad-main">
      <div id="ag-notify-toast" data-testid="agent-notify-toast" role="status" aria-live="polite" style="
        display:none;position:fixed;top:20px;right:20px;z-index:9999;min-width:280px;max-width:360px;
        background:#0f172a;color:#fff;padding:14px 16px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,0.25);
        border-left:4px solid #22c55e;font-family:Arial,Helvetica,sans-serif;font-size:14px;">
        <div style="display:flex;gap:10px;align-items:flex-start;">
          <span style="font-size:20px;line-height:1;">&#128276;</span>
          <div style="flex:1;">
            <div style="font-weight:700;margin-bottom:2px;" id="ag-notify-title">New chat</div>
            <div style="color:#cbd5e1;font-size:13px;" id="ag-notify-body">A chat was just assigned to you.</div>
            <div style="margin-top:8px;display:flex;gap:8px;">
              <a href="dashboard.php" id="ag-notify-open" data-testid="agent-notify-open" style="color:#38bdf8;text-decoration:none;font-weight:600;">Open</a>
              <button type="button" id="ag-notify-close" data-testid="agent-notify-close" style="margin-left:auto;background:transparent;border:0;color:#94a3b8;cursor:pointer;">Dismiss</button>
            </div>
          </div>
        </div>
      </div>
      <script>
      (function () {
        var sinceMsg = <?= (int)$bMsg ?>;
        var seen = null; // set of assigned conversation ids we've already seen
        var toast = document.getElementById('ag-notify-toast');
        var titleEl = document.getElementById('ag-notify-title');
        var bodyEl = document.getElementById('ag-notify-body');
        var openBtn = document.getElementById('ag-notify-open');
        var closeBtn = document.getElementById('ag-notify-close');
        var audioCtx = null, soundOn = true;
        try { soundOn = (localStorage.getItem('agNotifySound') || '1') === '1'; } catch (e) {}
        function beep() {
          if (!soundOn) return;
          try {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.18].forEach(function (delay) {
              var t = audioCtx.currentTime + delay;
              var osc = audioCtx.createOscillator(), gain = audioCtx.createGain();
              osc.type = 'sine'; osc.frequency.setValueAtTime(880, t);
              gain.gain.setValueAtTime(0.0001, t);
              gain.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
              gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.14);
              osc.connect(gain).connect(audioCtx.destination);
              osc.start(t); osc.stop(t + 0.16);
            });
          } catch (e) {}
        }
        function showToast(title, body, cid) {
          titleEl.textContent = title; bodyEl.textContent = body;
          openBtn.href = cid ? 'conversation.php?id=' + cid : 'dashboard.php';
          toast.style.display = 'block';
          clearTimeout(showToast._t);
          showToast._t = setTimeout(function () { toast.style.display = 'none'; }, 12000);
        }
        closeBtn.addEventListener('click', function () { toast.style.display = 'none'; });
        function unlock() {
          try { if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); if (audioCtx.state === 'suspended') audioCtx.resume(); } catch (e) {}
          document.removeEventListener('click', unlock); document.removeEventListener('keydown', unlock);
        }
        document.addEventListener('click', unlock);
        document.addEventListener('keydown', unlock);
        function poll() {
          fetch('notifications.php?since_msg=' + sinceMsg, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
              if (!d || !d.ok) return;
              var ids = d.assigned || [];
              if (seen === null) {
                seen = {}; ids.forEach(function (x) { seen[x.id] = 1; });
              } else {
                var fresh = ids.filter(function (x) { return !seen[x.id]; });
                ids.forEach(function (x) { seen[x.id] = 1; });
                if (fresh.length) {
                  showToast('New chat assigned to you', fresh[0].name + ' was just assigned to you.', fresh[0].id);
                  beep(); flashTitle();
                } else if (d.new_msg > 0) {
                  showToast('New message', (d.preview ? (d.preview.name + ': ' + d.preview.body) : 'You have a new message.'), d.preview ? d.preview.cid : null);
                  beep(); flashTitle();
                }
              }
              sinceMsg = d.max_msg || sinceMsg;
            }).catch(function () {});
        }
        function flashTitle() { var ot = document.title; document.title = '(!) ' + ot; setTimeout(function () { document.title = ot; }, 8000); }
        setInterval(poll, 5000);
        poll();
      })();
      </script>
<?php
}

function agent_foot(): void
{
    ?>
    </main>
  </div>
</body>
</html>
<?php
}
