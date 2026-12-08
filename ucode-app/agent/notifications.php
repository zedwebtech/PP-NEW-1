<?php
// Poll endpoint for the agent portal: reports the agent's assigned chats (for
// new-assignment alerts) plus any new customer messages in those chats.
require_once __DIR__ . '/inc.php';
$agent = agent_require();
header('Content-Type: application/json');

$db = get_db();
$aid = (int)$agent['id'];
agent_touch($db, $aid);

$sinceMsg = (int)($_GET['since_msg'] ?? 0);

// All chats currently assigned to this agent (for the assignment diff on the client).
$ar = $db->prepare("SELECT id, name FROM conversations WHERE assigned_agent_id = :a AND COALESCE(source,'chat') != 'lead' ORDER BY id DESC LIMIT 300");
$ar->execute([':a' => $aid]);
$assigned = array_map(function ($r) {
    return ['id' => (int)$r['id'], 'name' => (string)($r['name'] ?: 'Visitor')];
}, $ar->fetchAll());

// New customer messages in this agent's chats.
$m = $db->prepare("SELECT COUNT(*) c, COALESCE(MAX(m.id),0) max_id
    FROM messages m JOIN conversations c ON c.id = m.conversation_id
    WHERE m.sender='customer' AND c.assigned_agent_id = :a AND m.id > :s");
$m->execute([':a' => $aid, ':s' => $sinceMsg]);
$msg = $m->fetch();

$preview = null;
if ((int)$msg['c'] > 0) {
    $q = $db->prepare("SELECT c.id AS cid, c.name, m.body
        FROM messages m JOIN conversations c ON c.id = m.conversation_id
        WHERE m.sender='customer' AND c.assigned_agent_id = :a AND m.id > :s
        ORDER BY m.id DESC LIMIT 1");
    $q->execute([':a' => $aid, ':s' => $sinceMsg]);
    $preview = $q->fetch() ?: null;
}

echo json_encode([
    'ok' => true,
    'assigned' => $assigned,
    'new_msg' => (int)$msg['c'],
    'max_msg' => (int)$msg['max_id'] ?: $sinceMsg,
    'preview' => $preview ? [
        'cid' => (int)$preview['cid'],
        'name' => (string)($preview['name'] ?: 'Visitor'),
        'body' => mb_substr((string)$preview['body'], 0, 140),
    ] : null,
]);
