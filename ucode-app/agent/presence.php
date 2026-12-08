<?php
// Toggle the signed-in agent's presence between online and away.
require_once __DIR__ . '/inc.php';
$agent = agent_require();
$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    $state = ($_POST['presence'] ?? 'online') === 'away' ? 'away' : 'online';
    $db->prepare('UPDATE agents SET presence = :p, last_seen = :t WHERE id = :i')
       ->execute([':p' => $state, ':t' => gmdate('c'), ':i' => (int)$agent['id']]);
}
header('Location: dashboard.php');
exit;
