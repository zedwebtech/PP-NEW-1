<?php
require_once __DIR__ . '/inc.php';
admin_require();
$db = get_db();
$rows = $db->query("SELECT * FROM conversations WHERE COALESCE(source,'chat') != 'lead' ORDER BY id DESC")->fetchAll();
// Opening the Chat section clears its sidebar unread badge.
save_setting('nav_seen_chat', (string)(int)$db->query("SELECT COALESCE(MAX(id),0) FROM conversations WHERE COALESCE(source,'chat')='chat'")->fetchColumn());

$agentMap = [];
foreach ($db->query('SELECT id, name FROM agents') as $a) { $agentMap[(int)$a['id']] = $a['name']; }
$allAgents = $db->query('SELECT id, name, active FROM agents ORDER BY name')->fetchAll();

// Conversations that have any non-customer reply — if such a chat is unassigned,
// the admin handled it directly (agents only reply to their own assigned chats).
$adminHandled = [];
foreach ($db->query("SELECT DISTINCT conversation_id FROM messages WHERE sender != 'customer'") as $r) {
    $adminHandled[(int)$r['conversation_id']] = true;
}

function fmt_when2(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    return $ts ? date('M j, H:i', $ts) : '—';
}

function conv_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $ini = strtoupper(substr($parts[0] ?? '', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    return $ini !== '' ? $ini : '?';
}

$avatarColors = [
    ['#dbeafe', '#1d4ed8'], ['#dcfce7', '#15803d'], ['#fae8ff', '#a21caf'],
    ['#fee2e2', '#b91c1c'], ['#fef9c3', '#a16207'], ['#e0e7ff', '#4338ca'], ['#ccfbf1', '#0f766e'],
];

// Pre-compute status + counts.
$counts = ['all' => 0, 'callback' => 0, 'active' => 0, 'idle' => 0, 'unassigned' => 0];
foreach ($rows as &$c) {
    $active = is_recent_active($c['updated_at'] ?: $c['created_at']);
    // A call-back request always surfaces under the Callbacks tab, regardless of recency.
    $status = ((int)($c['is_callback'] ?? 0)) === 1 ? 'callback' : ($active ? 'active' : 'idle');
    $c['_status'] = $status;
    // "Waiting to assign" = OPEN chats with no agent (matches the dashboard KPI).
    $c['_unassigned'] = empty($c['assigned_agent_id']) && (($c['status'] ?? 'open') === 'open');
    $counts['all']++;
    $counts[$status]++;
    if ($c['_unassigned']) $counts['unassigned']++;
}
unset($c);

admin_head('conversations', 'Chat');
$flash = take_flash();
?>
<div class="ad-page-head">
  <h1>Chat</h1>
  <p>All customer chats and leads. Open any row to reply — full visitor details show on the right.</p>
</div>

<style>
  .ad-th-check, .ad-td-check { width:38px; text-align:center; padding-right:0; }
  .chk-row, #chk-all { width:16px; height:16px; cursor:pointer; accent-color:#2563eb; }
  .ad-action-cell { display:flex; align-items:center; gap:8px; justify-content:flex-end; }
  .ad-tool-danger { color:#b91c1c; border-color:#fecaca !important; }
  .ad-tool-danger:not(:disabled):hover { background:#fee2e2; }
  .ad-tool-danger:disabled { opacity:.45; cursor:not-allowed; }
</style>

<?php if ($flash): ?>
  <div class="ad-<?= $flash['type'] === 'error' ? 'alert' : 'toast' ?>" data-testid="chat-flash"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="ad-card" data-testid="chat-list-card">
  <div class="ad-tabs" data-testid="chat-tabs">
    <button class="ad-tab active" data-filter="all" data-testid="tab-all">All <span class="ad-tab-count"><?= $counts['all'] ?></span></button>
    <button class="ad-tab" data-filter="callback" data-testid="tab-callbacks"><i class="ad-dotmini orange"></i> Callbacks <span class="ad-tab-count"><?= $counts['callback'] ?></span></button>
    <button class="ad-tab" data-filter="active" data-testid="tab-active"><i class="ad-dotmini green"></i> Active <span class="ad-tab-count"><?= $counts['active'] ?></span></button>
    <button class="ad-tab" data-filter="idle" data-testid="tab-idle"><i class="ad-dotmini grey"></i> Idle <span class="ad-tab-count"><?= $counts['idle'] ?></span></button>
    <button class="ad-tab" data-filter="unassigned" data-testid="tab-unassigned"><i class="ad-dotmini purple"></i> Waiting to assign <span class="ad-tab-count"><?= $counts['unassigned'] ?></span></button>
  </div>

  <div class="ad-toolbar">
    <button type="button" class="ad-tool-btn" id="btn-export" data-testid="chat-export-excel">Export Excel</button>
    <button type="button" class="ad-tool-btn" id="btn-print" data-testid="chat-print">Print</button>
    <form method="post" action="delete_conversation.php" id="bulk-del-form" style="margin:0;">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="ids" id="bulk-del-ids">
      <button type="submit" class="ad-tool-btn ad-tool-danger" id="btn-bulk-del" data-testid="chat-bulk-delete" disabled>
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
        Delete selected (<span id="bulk-del-count">0</span>)
      </button>
    </form>
  </div>

  <div class="ad-search">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" id="chat-search" placeholder="Search by name, email or phone…" data-testid="chat-search">
  </div>

  <div class="ad-table-wrap">
  <table class="ad-table ad-chat-table" id="chatTable">
    <thead><tr>
      <th class="ad-th-check"><input type="checkbox" id="chk-all" data-testid="chat-check-all" aria-label="Select all"></th>
      <th>Name</th><th>Email / Mobile</th><th>Phone</th><th>Status</th><th>Agent</th><th>When</th><th class="ad-th-action">Action</th>
    </tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="8" class="ad-empty">No conversations yet. They'll appear here when visitors start a chat.</td></tr>
      <?php else: foreach ($rows as $i => $c):
        $st = $c['_status'];
        $col = $avatarColors[crc32((string)$c['name']) % count($avatarColors)];
        $statusLabel = $st === 'active' ? 'Active' : ($st === 'callback' ? 'Callback' : 'Idle');
        $search = strtolower($c['name'] . ' ' . $c['email'] . ' ' . $c['phone']);
      ?>
        <tr class="ad-chat-row" data-status="<?= $st ?>" data-assigned="<?= $c['_unassigned'] ? '0' : '1' ?>" data-search="<?= e($search) ?>">
          <td class="ad-td-check"><input type="checkbox" class="chk-row" value="<?= (int)$c['id'] ?>" data-testid="chat-check-<?= (int)$c['id'] ?>" aria-label="Select chat"></td>
          <td>
            <div class="ad-name-cell">
              <span class="ad-avatar" style="background:<?= $col[0] ?>;color:<?= $col[1] ?>;"><?= e(conv_initials($c['name'])) ?></span>
              <div class="ad-name-txt">
                <strong><?= e($c['name'] ?: 'Visitor') ?></strong>
                <small><i class="ad-dotmini <?= $st === 'active' ? 'green' : ($st === 'callback' ? 'orange' : 'grey') ?>"></i> <?= $statusLabel ?></small>
              </div>
            </div>
          </td>
          <td><?= e($c['email'] ?: '—') ?></td>
          <td><?= e($c['phone'] ?: '—') ?></td>
          <td><span class="ad-badge ad-badge-<?= $st ?>"><i class="ad-dotmini <?= $st === 'active' ? 'green' : ($st === 'callback' ? 'orange' : 'grey') ?>"></i> <?= $statusLabel ?></span></td>
          <td><?php $convAid = (int)($c['assigned_agent_id'] ?? 0); ?>
            <form method="post" action="assign_conversation.php" style="margin:0;">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <select name="agent_id" onchange="this.form.submit()" data-testid="assign-select-<?= (int)$c['id'] ?>" style="max-width:150px;padding:6px 8px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;background:#fff;">
                <option value="0" <?= $convAid === 0 ? 'selected' : '' ?>><?= ($convAid === 0 && isset($adminHandled[(int)$c['id']])) ? 'Admin (handled)' : 'Unassigned' ?></option>
                <?php foreach ($allAgents as $ag): ?>
                  <option value="<?= (int)$ag['id'] ?>" <?= $convAid === (int)$ag['id'] ? 'selected' : '' ?>><?= e($ag['name']) ?><?= (int)$ag['active'] === 1 ? '' : ' (off)' ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td class="ad-nowrap"><?= e(fmt_when2($c['created_at'])) ?></td>
          <td class="ad-th-action">
            <div class="ad-action-cell">
              <a href="conversation.php?id=<?= (int)$c['id'] ?>" class="ad-open-btn ad-open-solid" data-testid="open-conv-<?= (int)$c['id'] ?>">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                Open
              </a>
              <form method="post" action="delete_conversation.php" class="ad-del-form" data-name="<?= e($c['name'] ?: 'this chat') ?>" data-testid="delete-conv-form-<?= (int)$c['id'] ?>" style="margin:0;">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="ad-trash-btn" aria-label="Delete chat" title="Delete chat" data-testid="delete-conv-<?= (int)$c['id'] ?>">
                  <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                  </svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
  <div class="ad-empty" id="chat-no-results" style="display:none;">No conversations match your search.</div>
</div>

<script>
(function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('.ad-chat-row'));
  var tabs = document.querySelectorAll('.ad-tab');
  var search = document.getElementById('chat-search');
  var noResults = document.getElementById('chat-no-results');
  var filter = 'all';

  function apply() {
    var q = (search.value || '').trim().toLowerCase();
    var shown = 0;
    rows.forEach(function (r) {
      var okTab;
      if (filter === 'all') okTab = true;
      else if (filter === 'unassigned') okTab = r.getAttribute('data-assigned') === '0';
      else okTab = r.getAttribute('data-status') === filter;
      var okSearch = q === '' || r.getAttribute('data-search').indexOf(q) > -1;
      var vis = okTab && okSearch;
      r.style.display = vis ? '' : 'none';
      if (vis) shown++;
    });
    if (noResults) noResults.style.display = (rows.length && shown === 0) ? 'block' : 'none';
    updateBulk();
  }

  // ---- Multi-select + bulk delete ----
  var chkAll = document.getElementById('chk-all');
  var bulkBtn = document.getElementById('btn-bulk-del');
  var bulkCount = document.getElementById('bulk-del-count');
  var bulkForm = document.getElementById('bulk-del-form');
  var bulkIds = document.getElementById('bulk-del-ids');
  function rowChecks() { return Array.prototype.slice.call(document.querySelectorAll('.chk-row')); }
  function visibleChecks() { return rowChecks().filter(function (c) { var tr = c.closest('tr'); return tr && tr.style.display !== 'none'; }); }
  function updateBulk() {
    var checked = rowChecks().filter(function (c) { return c.checked; });
    if (bulkCount) bulkCount.textContent = checked.length;
    if (bulkBtn) bulkBtn.disabled = checked.length === 0;
    var vis = visibleChecks();
    var visChecked = vis.filter(function (c) { return c.checked; });
    if (chkAll) {
      chkAll.checked = vis.length > 0 && visChecked.length === vis.length;
      chkAll.indeterminate = visChecked.length > 0 && visChecked.length < vis.length;
    }
  }
  rowChecks().forEach(function (c) { c.addEventListener('change', updateBulk); });
  if (chkAll) chkAll.addEventListener('change', function () {
    visibleChecks().forEach(function (c) { c.checked = chkAll.checked; });
    updateBulk();
  });
  if (bulkForm) bulkForm.addEventListener('submit', function (ev) {
    var checked = rowChecks().filter(function (c) { return c.checked; });
    if (checked.length === 0) { ev.preventDefault(); return; }
    if (!window.confirm('Delete ' + checked.length + ' selected chat' + (checked.length === 1 ? '' : 's') + '? This cannot be undone.')) { ev.preventDefault(); return; }
    bulkIds.value = checked.map(function (c) { return c.value; }).join(',');
  });

  function activate(name) {
    var target = null;
    tabs.forEach(function (x) {
      var on = x.getAttribute('data-filter') === name;
      x.classList.toggle('active', on);
      if (on) target = x;
    });
    if (target) {
      filter = name;
      apply();
      // Keep the chosen tab in the URL so the 20s auto-reload preserves it.
      try { history.replaceState(null, '', name === 'all' ? location.pathname : location.pathname + '?filter=' + name); } catch (e) {}
    }
  }

  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      activate(t.getAttribute('data-filter'));
    });
  });
  if (search) search.addEventListener('input', apply);

  // Deep-link from the dashboard KPI tiles: ?filter=callback|unassigned|active|idle
  var wanted = new URLSearchParams(location.search).get('filter');
  if (wanted) activate(wanted);

  document.getElementById('btn-print').addEventListener('click', function () { window.print(); });

  document.getElementById('btn-export').addEventListener('click', function () {
    var out = '<table border="1"><tr><th>Name</th><th>Email / Mobile</th><th>Phone</th><th>Status</th><th>When</th></tr>';
    rows.forEach(function (r) {
      if (r.style.display === 'none') return;
      var td = r.querySelectorAll('td');
      var name = r.querySelector('.ad-name-txt strong');
      out += '<tr>' +
        '<td>' + (name ? name.textContent.trim() : '') + '</td>' +
        '<td>' + td[2].textContent.trim() + '</td>' +
        '<td>' + td[3].textContent.trim() + '</td>' +
        '<td>' + td[4].textContent.trim() + '</td>' +
        '<td>' + td[6].textContent.trim() + '</td></tr>';
    });
    out += '</table>';
    var blob = new Blob(['\ufeff' + out], { type: 'application/vnd.ms-excel' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'chats.xls';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
  });
})();
setTimeout(function () { if (!document.hidden && !document.querySelector('.chk-row:checked')) location.reload(); }, 20000);

// Trash-can — confirm before deleting a chat.
document.querySelectorAll('.ad-del-form').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    var who = f.getAttribute('data-name') || 'this chat';
    if (!window.confirm('Delete the chat with ' + who + '? This cannot be undone.')) {
      ev.preventDefault();
    }
  });
});
</script>
<?php admin_foot(); ?>
