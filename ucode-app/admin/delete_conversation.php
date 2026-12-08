<?php
// Admin-only endpoint to delete a chat conversation and all of its messages.
// Called from the trash-can icon on the chat list and inside a chat view.

require_once __DIR__ . '/inc.php';
admin_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    header('Location: conversations.php');
    exit;
}

// Accept a single id OR a comma-separated list of ids (bulk delete).
$ids = [];
if (isset($_POST['ids']) && trim((string)$_POST['ids']) !== '') {
    foreach (explode(',', (string)$_POST['ids']) as $x) { $x = (int)$x; if ($x > 0) $ids[] = $x; }
} elseif (($one = (int)($_POST['id'] ?? 0)) > 0) {
    $ids[] = $one;
}

if ($ids) {
    $db = get_db();
    $in = implode(',', array_fill(0, count($ids), '?'));
    $db->prepare("DELETE FROM messages WHERE conversation_id IN ($in)")->execute($ids);
    $db->prepare("DELETE FROM conversations WHERE id IN ($in)")->execute($ids);
    set_flash('success', count($ids) === 1 ? 'Chat deleted.' : count($ids) . ' chats deleted.');
}

header('Location: conversations.php');
exit;
