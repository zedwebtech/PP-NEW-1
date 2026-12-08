<?php
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/../includes/capture.php';
$agent = agent_require();
$db = get_db();
$aid = (int)$agent['id'];

$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare('SELECT * FROM conversations WHERE id = :i');
$st->execute([':i' => $id]);
$conv = $st->fetch();

// Agents can only open chats assigned to them.
if (!$conv || (int)($conv['assigned_agent_id'] ?? 0) !== $aid) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    if (isset($_POST['set_status'])) {
        $ns = $_POST['set_status'] === 'closed' ? 'closed' : 'open';
        $db->prepare('UPDATE conversations SET status = :s, updated_at = :u WHERE id = :i')
           ->execute([':s' => $ns, ':u' => gmdate('c'), ':i' => $id]);
        header('Location: conversation.php?id=' . $id);
        exit;
    }
    $body = trim($_POST['body'] ?? '');
    if ($body !== '') {
        $db->prepare('INSERT INTO messages (conversation_id, sender, body, created_at) VALUES (:c,"agent",:b,:t)')
           ->execute([':c' => $id, ':b' => $body, ':t' => gmdate('c')]);
        $db->prepare('UPDATE conversations SET updated_at = :u WHERE id = :i')->execute([':u' => gmdate('c'), ':i' => $id]);
    }
    header('Location: conversation.php?id=' . $id);
    exit;
}

$mst = $db->prepare('SELECT * FROM messages WHERE conversation_id = :c ORDER BY id ASC');
$mst->execute([':c' => $id]);
$messages = $mst->fetchAll();
$convStatus = $conv['status'] ?? 'open';

function ag_detail(string $label, ?string $val): void
{
    echo '<div class="ad-detail"><span>' . e($label) . '</span><strong>' . e($val ?: '—') . '</strong></div>';
}

agent_head('dashboard', 'Chat with ' . $conv['name'], $agent);
?>
<a href="dashboard.php" class="ad-link ad-back" data-testid="agent-back">← Back to my chats</a>
<h1 class="ad-conv-title">Chat with <?= e($conv['name']) ?></h1>

<div class="ad-conv-grid">
  <div class="ad-card ad-thread-card">
    <div class="ad-thread" data-testid="agent-thread">
      <?php if (!$messages): ?>
        <p class="ad-empty">No messages yet.</p>
      <?php else: foreach ($messages as $m): ?>
        <div class="ad-msg <?= $m['sender'] === 'customer' ? 'in' : 'out' ?>"><?= e($m['body']) ?></div>
      <?php endforeach; endif; ?>
    </div>
    <?php if ($convStatus === 'open'): ?>
    <form method="post" class="ad-reply" data-testid="agent-reply-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="text" name="body" placeholder="Type your reply…" data-testid="agent-reply-input" autocomplete="off" required>
      <button type="submit" class="ad-btn" data-testid="agent-reply-send">Send</button>
    </form>
    <?php else: ?>
      <p class="ad-empty" style="margin-top:10px;">This chat is closed. Re-open it to reply.</p>
    <?php endif; ?>
  </div>

  <div class="ad-card ad-details" data-testid="agent-conv-details">
    <h2>Status</h2>
    <div class="ad-detail"><span>Current</span><strong><?= $convStatus === 'closed' ? 'Closed' : 'Open' ?></strong></div>
    <form method="post" style="margin:10px 0 16px;">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php if ($convStatus === 'closed'): ?>
        <input type="hidden" name="set_status" value="open">
        <button type="submit" class="ad-btn ad-btn-ghost" data-testid="agent-reopen-btn" style="width:100%;">Re-open chat</button>
      <?php else: ?>
        <input type="hidden" name="set_status" value="closed">
        <button type="submit" class="ad-btn ad-btn-ghost" data-testid="agent-close-btn" style="width:100%;">Close chat</button>
      <?php endif; ?>
    </form>

    <h2>Customer</h2>
    <?php
      ag_detail('Name', $conv['name']);
      ag_detail('Email / mobile', $conv['email']);
      ag_detail('Phone', $conv['phone']);
    ?>
    <h2 class="ad-details-sub">🖥️ Device &amp; location</h2>
    <?php foreach (device_location_rows($conv) as $label => $val) ag_detail($label, $val); ?>
  </div>
</div>
<script>setTimeout(function(){ if(!document.hidden) location.reload(); }, 15000);</script>
<?php agent_foot(); ?>
