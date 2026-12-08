<?php
// Admin endpoint: manually assign (or unassign) a conversation to an agent.
require_once __DIR__ . '/inc.php';
admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    $id  = (int)($_POST['id'] ?? 0);
    $aid = (int)($_POST['agent_id'] ?? 0);
    if ($id > 0) {
        $db = get_db();
        if ($aid > 0) {
            $db->prepare('UPDATE conversations SET assigned_agent_id = :a WHERE id = :i')->execute([':a' => $aid, ':i' => $id]);
        } else {
            $db->prepare('UPDATE conversations SET assigned_agent_id = NULL WHERE id = :i')->execute([':i' => $id]);
        }
        set_flash('success', 'Assignment updated.');
    }
}
$back = $_POST['back'] ?? 'conversations.php';
header('Location: ' . (strpos($back, 'conversation.php') === 0 ? $back : 'conversations.php'));
exit;
