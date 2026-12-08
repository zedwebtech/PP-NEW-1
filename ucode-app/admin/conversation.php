<?php
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/../includes/capture.php';
admin_require();
$db = get_db();

$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare('SELECT * FROM conversations WHERE id = :i');
$st->execute([':i' => $id]);
$conv = $st->fetch();
if (!$conv) { header('Location: conversations.php'); exit; }

// Agent reply / assignment / status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    if (array_key_exists('assign_agent', $_POST)) {
        $aid = (int)$_POST['assign_agent'];
        if ($aid > 0) {
            $db->prepare('UPDATE conversations SET assigned_agent_id = :a WHERE id = :i')->execute([':a' => $aid, ':i' => $id]);
        } else {
            $db->prepare('UPDATE conversations SET assigned_agent_id = NULL WHERE id = :i')->execute([':i' => $id]);
        }
        set_flash('success', 'Assignment updated.');
        header('Location: conversation.php?id=' . $id);
        exit;
    }
    if (isset($_POST['set_status'])) {
        $ns = $_POST['set_status'] === 'closed' ? 'closed' : 'open';
        $db->prepare('UPDATE conversations SET status = :s, updated_at = :u WHERE id = :i')
           ->execute([':s' => $ns, ':u' => gmdate('c'), ':i' => $id]);
        set_flash('success', $ns === 'closed' ? 'Chat closed — agent capacity freed.' : 'Chat re-opened.');
        header('Location: conversation.php?id=' . $id);
        exit;
    }
    $body = trim($_POST['body'] ?? '');
    if ($body !== '') {
        $ins = $db->prepare('INSERT INTO messages (conversation_id, sender, body, created_at) VALUES (:c,"agent",:b,:t)');
        $ins->execute([':c' => $id, ':b' => $body, ':t' => gmdate('c')]);
        $db->prepare('UPDATE conversations SET updated_at = :u WHERE id = :i')->execute([':u' => gmdate('c'), ':i' => $id]);
    }
    header('Location: conversation.php?id=' . $id);
    exit;
}

$mst = $db->prepare('SELECT * FROM messages WHERE conversation_id = :c ORDER BY id ASC');
$mst->execute([':c' => $id]);
$messages = $mst->fetchAll();

$agents = $db->query('SELECT id, name, email, active, max_chats FROM agents ORDER BY name')->fetchAll();
$assignedId = (int)($conv['assigned_agent_id'] ?? 0);
$convStatus = $conv['status'] ?? 'open';

// If an unassigned chat has any non-customer replies, the admin handled it directly
// (agents can only reply to chats assigned to them), so we credit "Admin".
$adminReplied = false;
foreach ($messages as $m) { if (($m['sender'] ?? '') !== 'customer') { $adminReplied = true; break; } }

function detail_row(string $label, ?string $val): void
{
    echo '<div class="ad-detail"><span>' . e($label) . '</span><strong>' . e($val ?: '—') . '</strong></div>';
}
$started = $conv['created_at'] ? date('M j, Y H:i', strtotime($conv['created_at'])) : '—';

admin_head('conversations', 'Chat with ' . $conv['name']);
?>
<a href="conversations.php" class="ad-link ad-back" data-testid="back-to-conversations">← Back to conversations</a>
<h1 class="ad-conv-title">Chat with <?= e($conv['name']) ?></h1>

<div class="ad-conv-grid">
  <div class="ad-card ad-thread-card">
    <div id="tracking" class="ad-thread" data-testid="admin-thread">
      <?php if (!$messages): ?>
        <p class="ad-empty">No messages yet.</p>
      <?php else: foreach ($messages as $m): ?>
        <div class="ad-msg <?= $m['sender'] === 'customer' ? 'in' : 'out' ?>"><?= e($m['body']) ?></div>
      <?php endforeach; endif; ?>
    </div>
    <form method="post" class="ad-reply" data-testid="admin-reply-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="text" name="body" placeholder="Type your reply…" data-testid="admin-reply-input" autocomplete="off" required>
      <button type="submit" class="ad-btn" data-testid="admin-reply-send">Send</button>
    </form>
  </div>

  <div class="ad-card ad-details" data-testid="customer-details">
    <h2>Assignment</h2>
    <?php
      $assignedName = '';
      foreach ($agents as $ag) { if ((int)$ag['id'] === $assignedId) { $assignedName = $ag['name']; break; } }
    ?>
    <?php if ($assignedId && $assignedName !== ''): ?>
      <div class="ad-detail" data-testid="accepted-by"><span>Handled by</span><strong style="color:#1a8f4c;">✓ <?= e($assignedName) ?></strong></div>
    <?php elseif ($adminReplied): ?>
      <div class="ad-detail" data-testid="accepted-by"><span>Handled by</span><strong style="color:#1a8f4c;">✓ Admin</strong></div>
    <?php else: ?>
      <div class="ad-detail" data-testid="accepted-by"><span>Handled by</span><strong style="color:#c2760c;">Awaiting an agent</strong></div>
    <?php endif; ?>
    <div class="ad-detail"><span>Status</span><strong><?= $convStatus === 'closed' ? 'Closed' : 'Open' ?></strong></div>
    <form method="post" style="margin:10px 0 6px;" data-testid="assign-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label style="display:block;font-size:12px;color:#64748b;margin-bottom:4px;">Assigned agent</label>
      <select name="assign_agent" onchange="this.form.submit()" data-testid="assign-agent-select" style="width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;">
        <option value="0" <?= $assignedId === 0 ? 'selected' : '' ?>>Unassigned</option>
        <?php foreach ($agents as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= $assignedId === (int)$a['id'] ? 'selected' : '' ?>>
            <?= e($a['name']) ?><?= (int)$a['active'] === 1 ? '' : ' (disabled)' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
    <form method="post" style="margin-bottom:14px;" data-testid="status-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php if ($convStatus === 'closed'): ?>
        <input type="hidden" name="set_status" value="open">
        <button type="submit" class="ad-btn ad-btn-ghost" data-testid="reopen-chat-btn" style="width:100%;">Re-open chat</button>
      <?php else: ?>
        <input type="hidden" name="set_status" value="closed">
        <button type="submit" class="ad-btn ad-btn-ghost" data-testid="close-chat-btn" style="width:100%;">Close chat</button>
      <?php endif; ?>
    </form>

    <h2>Customer</h2>
    <?php
      detail_row('Source', ucfirst($conv['source'] ?? 'chat'));
      detail_row('Name', $conv['name']);
      detail_row('Email / mobile', $conv['email']);
      if (($conv['source'] ?? '') === 'lead') detail_row('Access code', $conv['access_code'] ?? '');
      detail_row('Phone', $conv['phone']);
    ?>
    <h2 class="ad-details-sub">🖥️ Customer device &amp; location</h2>
    <?php foreach (device_location_rows($conv) as $label => $val) detail_row($label, $val); ?>
  </div>
</div>
<script>
(function () {
  var cid = <?= (int)$id ?>;
  var thread = document.getElementById('tracking');
  if (!thread) return;
  var lastCount = <?= count($messages) ?>;
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
  function refresh() {
    fetch('../chat-api.php?action=poll&cid=' + cid, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok || !d.messages) return;
        if (d.messages.length === lastCount) return;   // nothing new
        var atBottom = (thread.scrollHeight - thread.scrollTop - thread.clientHeight) < 60;
        lastCount = d.messages.length;
        var html = '';
        d.messages.forEach(function (m) {
          html += '<div class="ad-msg ' + (m.sender === 'customer' ? 'in' : 'out') + '">' + esc(m.body) + '</div>';
        });
        thread.innerHTML = html;
        if (atBottom) thread.scrollTop = thread.scrollHeight;
      })
      .catch(function () {});
  }
  setInterval(refresh, 4000);   // live: customer messages appear without reloading
})();
</script>
<?php admin_foot(); ?>
