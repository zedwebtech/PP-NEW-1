<?php
require_once __DIR__ . '/inc.php';
admin_require();
$db = get_db();

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    $act = $_POST['act'] ?? '';

    if ($act === 'add') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 4) {
            $flash = 'Please enter a name, a valid email and a password (min 4 characters).';
        } else {
            $exists = $db->prepare('SELECT id FROM agents WHERE email = :e');
            $exists->execute([':e' => $email]);
            if ($exists->fetch()) {
                $flash = 'An agent with that email already exists.';
            } else {
                $db->prepare('INSERT INTO agents (name, email, password_hash, active, created_at) VALUES (:n,:e,:h,1,:t)')
                   ->execute([':n' => $name, ':e' => $email, ':h' => password_hash($pass, PASSWORD_DEFAULT), ':t' => gmdate('c')]);
                $flash = 'Agent created. They can now log in at /agent/login.php';
            }
        }
    } elseif ($act === 'toggle') {
        $db->prepare('UPDATE agents SET active = 1 - active WHERE id = :i')->execute([':i' => (int)($_POST['id'] ?? 0)]);
        $flash = 'Agent status updated.';
    } elseif ($act === 'resetpw') {
        $id   = (int)($_POST['id'] ?? 0);
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($pass) >= 4) {
            $db->prepare('UPDATE agents SET password_hash = :h WHERE id = :i')
               ->execute([':h' => password_hash($pass, PASSWORD_DEFAULT), ':i' => $id]);
            $flash = 'Password reset.';
        } else {
            $flash = 'Password must be at least 4 characters.';
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('UPDATE conversations SET assigned_agent_id = NULL WHERE assigned_agent_id = :i')->execute([':i' => $id]);
        $db->prepare('DELETE FROM agents WHERE id = :i')->execute([':i' => $id]);
        $flash = 'Agent deleted.';
    }

    $_SESSION['agents_flash'] = $flash;
    header('Location: agents.php');
    exit;
}
if (!empty($_SESSION['agents_flash'])) { $flash = $_SESSION['agents_flash']; unset($_SESSION['agents_flash']); }

$agents = $db->query('SELECT * FROM agents ORDER BY id ASC')->fetchAll();

admin_head('agents', 'Agents');
?>
<div class="ad-page-head">
  <h1>Agents</h1>
  <p>Create support users who log in at <b>/agent/login.php</b>. Assign any chat to an agent from the <a href="conversations.php" class="ad-link">Chat</a> page and it will appear in their portal instantly with a notification.</p>
</div>

<?php if ($flash): ?><div class="ad-toast" data-testid="agents-flash"><?= e($flash) ?></div><?php endif; ?>

<form method="post" class="ad-card ad-form" style="max-width:640px;margin-bottom:24px;" data-testid="agent-add-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="act" value="add">
  <h2 style="margin-top:0;">Add an agent</h2>
  <label>Full name</label>
  <input type="text" name="name" placeholder="Jane Doe" data-testid="agent-name" required>
  <label>Email (used to log in)</label>
  <input type="email" name="email" placeholder="jane@company.com" data-testid="agent-email" required>
  <label>Password</label>
  <input type="text" name="password" placeholder="Set a password" data-testid="agent-password" required>
  <div style="margin-top:12px;"><button type="submit" class="ad-btn" data-testid="agent-create">Create agent</button></div>
</form>

<div class="ad-card" data-testid="agents-list-card">
  <div class="ad-card-head"><h2>Agents (<?= count($agents) ?>)</h2></div>
  <table class="ad-table">
    <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (!$agents): ?>
        <tr><td colspan="4" class="ad-empty">No agents yet. Add one above.</td></tr>
      <?php else: foreach ($agents as $a): $aid = (int)$a['id']; $active = (int)$a['active'] === 1; ?>
        <tr data-testid="agent-row-<?= $aid ?>">
          <td><strong><?= e($a['name']) ?></strong></td>
          <td><?= e($a['email']) ?></td>
          <td><span class="ad-badge <?= $active ? 'open' : '' ?>"><?= $active ? 'Enabled' : 'Disabled' ?></span></td>
          <td>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="act" value="toggle">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <button type="submit" class="ad-btn ad-btn-ghost" data-testid="agent-toggle-<?= $aid ?>"><?= $active ? 'Disable' : 'Enable' ?></button>
              </form>
              <form method="post" onsubmit="var p=prompt('New password for <?= e($a['name']) ?>:'); if(!p){return false;} this.password.value=p; return true;">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="act" value="resetpw">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <input type="hidden" name="password" value="">
                <button type="submit" class="ad-btn ad-btn-ghost" data-testid="agent-resetpw-<?= $aid ?>">Reset password</button>
              </form>
              <form method="post" onsubmit="return confirm('Delete agent <?= e($a['name']) ?>? Their chats become unassigned.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <button type="submit" class="ad-btn ad-btn-danger" data-testid="agent-delete-<?= $aid ?>">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
