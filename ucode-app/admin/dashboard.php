<?php
require_once __DIR__ . '/inc.php';
admin_require();
$db = get_db();

$NONLEAD = "COALESCE(source,'chat') != 'lead'";

$total = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE $NONLEAD")->fetch()['c'];
$open  = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE status='open' AND $NONLEAD")->fetch()['c'];
$closed = max(0, $total - $open);
$msgs  = (int)$db->query("SELECT COUNT(*) c FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE COALESCE(c.source,'chat')!='lead'")->fetch()['c'];
$leads = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE COALESCE(source,'chat')='lead'")->fetch()['c'];
$callbackOpen = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE COALESCE(is_callback,0)=1 AND status='open' AND $NONLEAD")->fetch()['c'];
$unassigned = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE assigned_agent_id IS NULL AND status='open' AND $NONLEAD")->fetch()['c'];
$today = gmdate('Y-m-d');
$todayCount = (int)$db->query("SELECT COUNT(*) c FROM conversations WHERE substr(created_at,1,10)='$today' AND $NONLEAD")->fetch()['c'];
$smtpOn = setting('smtp_enabled') === '1';

// Chats per day — last 7 days.
$daily = [];
for ($i = 6; $i >= 0; $i--) { $daily[gmdate('Y-m-d', strtotime("-$i day"))] = 0; }
$from = gmdate('Y-m-d', strtotime('-6 day'));
foreach ($db->query("SELECT substr(created_at,1,10) d, COUNT(*) c FROM conversations WHERE $NONLEAD AND substr(created_at,1,10) >= '$from' GROUP BY d") as $r) {
    if (isset($daily[$r['d']])) $daily[$r['d']] = (int)$r['c'];
}
$dailyMax = max(1, max($daily));
$weekTotal = array_sum($daily);

// Status donut segments.
$openNonCb = max(0, $open - $callbackOpen);
$a1 = $total ? ($openNonCb / $total) * 360 : 0;
$a2 = $total ? ($callbackOpen / $total) * 360 : 0;
$seg1 = round($a1, 1); $seg2 = round($a1 + $a2, 1);

// Agent workload (active agents, open assigned chats).
$agentLoad = $db->query("SELECT a.name,
    (SELECT COUNT(*) FROM conversations c WHERE c.assigned_agent_id=a.id AND c.status='open' AND COALESCE(c.source,'chat')!='lead') AS load
    FROM agents a WHERE a.active=1 ORDER BY load DESC, a.name ASC LIMIT 6")->fetchAll();
$loadMax = 1;
foreach ($agentLoad as $al) { $loadMax = max($loadMax, (int)$al['load']); }

// Recent activity feed.
$feed = $db->query("SELECT c.id, c.name, c.created_at, c.is_callback,
    (SELECT body FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) last_body,
    (SELECT sender FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) last_sender
    FROM conversations c WHERE COALESCE(c.source,'chat')!='lead' ORDER BY c.id DESC LIMIT 6")->fetchAll();

function d_when(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    if (!$ts) return '—';
    $diff = time() - $ts;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return date('M j', $ts);
}
function d_initials(string $name): string
{
    $p = preg_split('/\s+/', trim($name));
    $s = strtoupper(substr($p[0] ?? '', 0, 1) . (isset($p[1]) ? substr($p[1], 0, 1) : ''));
    return $s !== '' ? $s : '?';
}
$hour = (int)date('G');
$hello = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

admin_head('dashboard', 'Dashboard');
?>
<style>
  .dash-wrap { --d-blue:#4f46e5; --d-ink:#0f172a; }
  .dash-hero { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:22px; }
  .dash-hero h1 { margin:0 0 4px; font-size:26px; font-weight:800; color:var(--d-ink); letter-spacing:-0.02em; }
  .dash-hero p { margin:0; color:#64748b; font-size:14px; }
  .dash-date { background:#fff; border:1px solid #e6e9ef; border-radius:12px; padding:10px 16px; font-size:13px; font-weight:700; color:#334155; box-shadow:0 2px 8px rgba(15,23,42,.04); }

  .dash-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:20px; }
  .dash-kpi { position:relative; background:#fff; border:1px solid #e9ecf4; border-radius:18px; padding:20px; color:var(--d-ink); overflow:hidden; box-shadow:0 1px 2px rgba(16,24,40,.04), 0 8px 24px rgba(16,24,40,.05); }
  .dash-kpi .k-ico { width:44px; height:44px; border-radius:13px; display:flex; align-items:center; justify-content:center; margin-bottom:16px; }
  .dash-kpi .k-num { font-size:32px; font-weight:800; line-height:1; letter-spacing:-0.03em; color:var(--d-ink); }
  .dash-kpi .k-lab { margin-top:6px; font-size:13px; font-weight:600; color:#64748b; }
  .dash-kpi .k-sub { position:absolute; top:18px; right:18px; font-size:11.5px; font-weight:800; padding:3px 10px; border-radius:20px; }
  a.dash-kpi { text-decoration:none; cursor:pointer; transition:transform .18s cubic-bezier(.16,1,.3,1), box-shadow .18s ease, border-color .18s ease; }
  a.dash-kpi:hover { transform:translateY(-4px); box-shadow:0 16px 34px rgba(15,23,42,.12); border-color:#dde2ee; }
  a.dash-kpi .k-go { position:absolute; bottom:16px; right:16px; opacity:0; transform:translateX(-4px); transition:opacity .18s ease, transform .18s ease; stroke:#cbd5e1; }
  a.dash-kpi:hover .k-go { opacity:1; transform:translateX(0); }
  .k-blue   .k-ico { background:linear-gradient(135deg,#6366f1,#4f46e5); } .k-blue   .k-sub { background:#eef0ff; color:#4f46e5; }
  .k-green  .k-ico { background:linear-gradient(135deg,#34d399,#059669); } .k-green  .k-sub { background:#e7f7ee; color:#059669; }
  .k-orange .k-ico { background:linear-gradient(135deg,#fbbf24,#ea580c); } .k-orange .k-sub { background:#fff1e4; color:#ea580c; }
  .k-purple .k-ico { background:linear-gradient(135deg,#c084fc,#7c3aed); } .k-purple .k-sub { background:#f6ecff; color:#7c3aed; }

  .dash-grid { display:grid; grid-template-columns:1.6fr 1fr; gap:16px; margin-bottom:20px; }
  .dash-grid-2 { display:grid; grid-template-columns:1fr 1.3fr; gap:16px; }
  .dash-panel { background:#fff; border:1px solid #e9ecf2; border-radius:18px; padding:20px 22px; box-shadow:0 4px 16px rgba(15,23,42,.05); }
  .dash-panel h3 { margin:0 0 2px; font-size:15px; font-weight:800; color:var(--d-ink); }
  .dash-panel .p-sub { margin:0 0 18px; font-size:12.5px; color:#94a3b8; }

  /* Bar chart */
  .dash-bars { display:flex; align-items:flex-end; gap:10px; height:170px; padding-top:10px; }
  .dash-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:8px; height:100%; }
  .dash-bar-track { flex:1; width:100%; display:flex; align-items:flex-end; }
  .dash-bar { width:100%; border-radius:8px 8px 4px 4px; background:linear-gradient(180deg,#60a5fa,#4f46e5); min-height:4px; transition:height .5s cubic-bezier(.16,1,.3,1); position:relative; }
  .dash-bar span { position:absolute; top:-20px; left:0; right:0; text-align:center; font-size:11px; font-weight:800; color:#1e40af; }
  .dash-bar-lab { font-size:11px; font-weight:700; color:#94a3b8; }

  /* Donut */
  .dash-donut-row { display:flex; align-items:center; gap:22px; }
  .dash-donut { width:132px; height:132px; border-radius:50%; flex-shrink:0; position:relative; }
  .dash-donut::after { content:''; position:absolute; inset:20px; background:#fff; border-radius:50%; }
  .dash-donut-c { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:2; }
  .dash-donut-c b { font-size:26px; font-weight:800; color:var(--d-ink); line-height:1; }
  .dash-donut-c small { font-size:11px; color:#94a3b8; font-weight:700; }
  .dash-legend { display:flex; flex-direction:column; gap:12px; }
  .dash-leg { display:flex; align-items:center; gap:10px; font-size:13px; color:#334155; font-weight:600; }
  .dash-leg i { width:12px; height:12px; border-radius:4px; display:inline-block; }
  .dash-leg b { margin-left:auto; color:var(--d-ink); font-weight:800; }

  /* Workload bars */
  .dash-load { display:flex; flex-direction:column; gap:14px; }
  .dash-load-row { display:flex; align-items:center; gap:12px; }
  .dash-load-av { width:34px; height:34px; border-radius:10px; background:#eef2ff; color:#4338ca; font-weight:800; font-size:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .dash-load-main { flex:1; }
  .dash-load-top { display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px; }
  .dash-load-top strong { color:var(--d-ink); font-weight:700; }
  .dash-load-top span { color:#94a3b8; font-weight:700; }
  .dash-load-track { height:8px; background:#eef1f6; border-radius:6px; overflow:hidden; }
  .dash-load-fill { height:100%; border-radius:6px; background:linear-gradient(90deg,#34d399,#0d9488); }

  /* Feed */
  .dash-feed { display:flex; flex-direction:column; }
  .dash-feed-item { display:flex; gap:12px; padding:12px 0; border-bottom:1px solid #f1f3f7; }
  .dash-feed-item:last-child { border-bottom:0; }
  .dash-feed-av { width:38px; height:38px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:13px; flex-shrink:0; }
  .dash-feed-main { flex:1; min-width:0; }
  .dash-feed-main .f-top { display:flex; justify-content:space-between; gap:8px; }
  .dash-feed-main strong { font-size:13.5px; color:var(--d-ink); }
  .dash-feed-main .f-time { font-size:11.5px; color:#94a3b8; font-weight:700; white-space:nowrap; }
  .dash-feed-main .f-msg { font-size:12.5px; color:#64748b; margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .dash-feed-cb { display:inline-block; font-size:10px; font-weight:800; color:#c2410c; background:#ffedd5; padding:1px 7px; border-radius:20px; margin-left:6px; }
  .dash-empty { text-align:center; color:#94a3b8; font-size:13px; padding:24px 0; }
  .dash-feed-link { display:block; text-align:center; margin-top:14px; font-size:13px; font-weight:700; color:var(--d-blue); text-decoration:none; }

  @media (max-width:1040px){ .dash-kpis{grid-template-columns:repeat(2,1fr);} .dash-grid,.dash-grid-2{grid-template-columns:1fr;} }
</style>

<div class="dash-wrap">
  <div class="dash-hero">
    <div>
      <h1><?= $hello ?>, Admin 👋</h1>
      <p><?= $todayCount ?> new chat<?= $todayCount === 1 ? '' : 's' ?> today · <?= $weekTotal ?> in the last 7 days</p>
    </div>
    <div class="dash-date" data-testid="dash-date"><?= date('l, M j, Y') ?></div>
  </div>

  <div class="dash-kpis">
    <a href="conversations.php" class="dash-kpi k-blue" data-testid="kpi-open">
      <div class="k-ico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
      <div class="k-num"><?= $open ?></div><div class="k-lab">Open chats</div>
      <div class="k-sub"><?= $total ?> total</div>
      <svg class="k-go" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </a>
    <a href="conversations.php?filter=callback" class="dash-kpi k-orange" data-testid="kpi-callbacks">
      <div class="k-ico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg></div>
      <div class="k-num"><?= $callbackOpen ?></div><div class="k-lab">Callback requests</div>
      <svg class="k-go" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </a>
    <a href="conversations.php" class="dash-kpi k-green" data-testid="kpi-messages">
      <div class="k-ico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v12H5.17L4 17.17z"/><line x1="8" y1="9" x2="16" y2="9"/><line x1="8" y1="12" x2="13" y2="12"/></svg></div>
      <div class="k-num"><?= $msgs ?></div><div class="k-lab">Messages exchanged</div>
      <svg class="k-go" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </a>
    <a href="conversations.php?filter=unassigned" class="dash-kpi k-purple" data-testid="kpi-unassigned">
      <div class="k-ico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg></div>
      <div class="k-num"><?= $unassigned ?></div><div class="k-lab">Waiting to assign</div>
      <svg class="k-go" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </a>
  </div>

  <div class="dash-grid">
    <div class="dash-panel" data-testid="dash-chart">
      <h3>Chats — last 7 days</h3>
      <p class="p-sub"><?= $weekTotal ?> conversations started this week</p>
      <div class="dash-bars">
        <?php foreach ($daily as $day => $count): $h = round(($count / $dailyMax) * 100); ?>
          <div class="dash-bar-col">
            <div class="dash-bar-track">
              <div class="dash-bar" style="height:<?= max(4, $h) ?>%;"><?php if ($count > 0): ?><span><?= $count ?></span><?php endif; ?></div>
            </div>
            <div class="dash-bar-lab"><?= date('D', strtotime($day)) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="dash-panel" data-testid="dash-donut">
      <h3>Status breakdown</h3>
      <p class="p-sub">Across <?= $total ?> chats</p>
      <div class="dash-donut-row">
        <div class="dash-donut" style="background:<?= $total ? "conic-gradient(#4f46e5 0 {$seg1}deg,#ea580c {$seg1}deg {$seg2}deg,#cbd5e1 {$seg2}deg 360deg)" : '#eef1f6' ?>;">
          <div class="dash-donut-c"><b><?= $total ?></b><small>chats</small></div>
        </div>
        <div class="dash-legend">
          <div class="dash-leg"><i style="background:#4f46e5;"></i> Open <b><?= $openNonCb ?></b></div>
          <div class="dash-leg"><i style="background:#ea580c;"></i> Callback <b><?= $callbackOpen ?></b></div>
          <div class="dash-leg"><i style="background:#cbd5e1;"></i> Closed <b><?= $closed ?></b></div>
        </div>
      </div>
    </div>
  </div>

  <div class="dash-grid-2">
    <div class="dash-panel" data-testid="dash-workload">
      <h3>Agent workload</h3>
      <p class="p-sub">Open chats per active agent</p>
      <?php if (!$agentLoad): ?>
        <div class="dash-empty">No active agents yet.<br><a href="agents.php" class="ad-link">Add an agent →</a></div>
      <?php else: ?>
        <div class="dash-load">
          <?php foreach ($agentLoad as $al): $lw = round(((int)$al['load'] / $loadMax) * 100); ?>
            <div class="dash-load-row">
              <div class="dash-load-av"><?= e(d_initials($al['name'])) ?></div>
              <div class="dash-load-main">
                <div class="dash-load-top"><strong><?= e($al['name']) ?></strong><span><?= (int)$al['load'] ?> open</span></div>
                <div class="dash-load-track"><div class="dash-load-fill" style="width:<?= (int)$al['load'] ? max(6, $lw) : 0 ?>%;"></div></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="dash-panel" data-testid="dash-feed">
      <h3>Recent activity</h3>
      <p class="p-sub">Latest customer conversations</p>
      <?php if (!$feed): ?>
        <div class="dash-empty">No conversations yet. They'll appear here when visitors start a chat.</div>
      <?php else: ?>
        <div class="dash-feed">
          <?php
          $fc = [['#dbeafe','#1d4ed8'],['#dcfce7','#15803d'],['#fae8ff','#a21caf'],['#fee2e2','#b91c1c'],['#fef9c3','#a16207'],['#e0e7ff','#4338ca']];
          foreach ($feed as $i => $f): $col = $fc[$i % count($fc)];
            $snippet = $f['last_body'] ? (($f['last_sender'] === 'customer' ? '' : '↩ ') . $f['last_body']) : 'Started a conversation';
          ?>
            <a href="conversation.php?id=<?= (int)$f['id'] ?>" class="dash-feed-item" style="text-decoration:none;" data-testid="feed-item-<?= (int)$f['id'] ?>">
              <div class="dash-feed-av" style="background:<?= $col[0] ?>;color:<?= $col[1] ?>;"><?= e(d_initials($f['name'] ?: 'V')) ?></div>
              <div class="dash-feed-main">
                <div class="f-top">
                  <strong><?= e($f['name'] ?: 'Visitor') ?><?php if ((int)($f['is_callback'] ?? 0) === 1): ?><span class="dash-feed-cb">Callback</span><?php endif; ?></strong>
                  <span class="f-time"><?= e(d_when($f['created_at'])) ?></span>
                </div>
                <div class="f-msg"><?= e($snippet) ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
        <a href="conversations.php" class="dash-feed-link" data-testid="dash-view-all">View all chats →</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>setTimeout(function(){ if(!document.hidden) location.reload(); }, 30000);</script>
<?php admin_foot(); ?>
