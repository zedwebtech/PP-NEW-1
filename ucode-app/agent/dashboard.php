<?php
require_once __DIR__ . '/inc.php';
$agent = agent_require();
$db = get_db();
$aid = (int)$agent['id'];

$st = $db->prepare("SELECT * FROM conversations WHERE assigned_agent_id = :a AND COALESCE(source,'chat') != 'lead' ORDER BY (status='open') DESC, id DESC");
$st->execute([':a' => $aid]);
$rows = $st->fetchAll();

$openCount = 0;
foreach ($rows as $r) { if (($r['status'] ?? 'open') === 'open') $openCount++; }

function ag_when(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    return $ts ? date('M j, H:i', $ts) : '—';
}

agent_head('dashboard', 'My Chats', $agent);
?>
<div class="ad-page-head">
  <h1>My Chats</h1>
  <p>Chats the admin has assigned to you. Open one to reply. You'll get a notification whenever a new chat is assigned to you.</p>
</div>

<div class="ad-stats">
  <div class="ad-stat"><div class="ad-stat-num" data-testid="agent-open-count"><?= $openCount ?></div><div class="ad-stat-label">Open chats</div></div>
  <div class="ad-stat"><div class="ad-stat-num" data-testid="agent-total-count"><?= count($rows) ?></div><div class="ad-stat-label">Total assigned</div></div>
</div>

<div class="ad-card" data-testid="agent-chat-list">
  <table class="ad-table">
    <thead><tr><th>Name</th><th>Email / Mobile</th><th>Phone</th><th>Status</th><th>When</th><th class="ad-th-action">Action</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="ad-empty">No chats assigned to you yet. When the admin assigns you a chat, it appears here.</td></tr>
      <?php else: foreach ($rows as $c): $open = ($c['status'] ?? 'open') === 'open'; ?>
        <tr data-testid="agent-conv-row-<?= (int)$c['id'] ?>">
          <td><strong><?= e($c['name'] ?: 'Visitor') ?></strong></td>
          <td><?= e($c['email'] ?: '—') ?></td>
          <td><?= e($c['phone'] ?: '—') ?></td>
          <td><span class="ad-badge <?= $open ? 'open' : '' ?>"><?= $open ? 'Open' : 'Closed' ?></span></td>
          <td class="ad-nowrap"><?= e(ag_when($c['created_at'])) ?></td>
          <td class="ad-th-action"><a href="conversation.php?id=<?= (int)$c['id'] ?>" class="ad-open-btn ad-open-solid" data-testid="agent-open-conv-<?= (int)$c['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<script>setTimeout(function(){ if(!document.hidden) location.reload(); }, 15000);</script>
<?php agent_foot(); ?>
