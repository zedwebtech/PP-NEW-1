<?php
// Poll endpoint for the admin panel: reports any NEW customer chat activity
// (new chats or new inbound customer messages) since the caller's last id.
require_once __DIR__ . '/inc.php';
admin_require();
header('Content-Type: application/json');

$db = get_db();
$sinceMsg  = (int)($_GET['since_msg'] ?? 0);
$sinceConv = (int)($_GET['since_conv'] ?? 0);
$sinceLead = (int)($_GET['since_lead'] ?? 0);

// Only count activity from real chats — leads are email-only and excluded.
$sqlMsg = "SELECT COUNT(*) c, COALESCE(MAX(m.id),0) max_id
           FROM messages m
           JOIN conversations c ON c.id = m.conversation_id
           WHERE m.sender = 'customer'
             AND COALESCE(c.source,'chat') = 'chat'
             AND m.id > :s";
$row = $db->prepare($sqlMsg);
$row->execute([':s' => $sinceMsg]);
$msg = $row->fetch();

$sqlConv = "SELECT COUNT(*) c, COALESCE(MAX(id),0) max_id
            FROM conversations
            WHERE COALESCE(source,'chat') = 'chat'
              AND id > :s";
$row = $db->prepare($sqlConv);
$row->execute([':s' => $sinceConv]);
$conv = $row->fetch();

// Grab a short preview for the newest event (for the toast).
$preview = null;
if ((int)$msg['c'] > 0 || (int)$conv['c'] > 0) {
    $q = $db->prepare(
        "SELECT c.id AS cid, c.name, m.body, m.id AS mid
         FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE m.sender = 'customer'
           AND COALESCE(c.source,'chat') = 'chat'
           AND m.id > :s
         ORDER BY m.id DESC LIMIT 1"
    );
    $q->execute([':s' => $sinceMsg]);
    $preview = $q->fetch() ?: null;
}

// New website leads since the caller's last lead id.
$rl = $db->prepare("SELECT COUNT(*) c, COALESCE(MAX(id),0) max_id FROM leads WHERE id > :s");
$rl->execute([':s' => $sinceLead]);
$lead = $rl->fetch();
$leadPreview = null;
if ((int)$lead['c'] > 0) {
    $q = $db->prepare("SELECT id, email, name, phone FROM leads WHERE id > :s ORDER BY id DESC LIMIT 1");
    $q->execute([':s' => $sinceLead]);
    $leadPreview = $q->fetch() ?: null;
}

// Persistent unread counts for the sidebar badges (since the section was last opened).
$seenChatNav = (int) setting('nav_seen_chat', '0');
$seenLeadNav = (int) setting('nav_seen_lead', '0');
$unreadChat = (int)$db->query("SELECT COUNT(*) FROM conversations WHERE COALESCE(source,'chat')='chat' AND id > " . $seenChatNav)->fetchColumn();
$unreadLead = (int)$db->query("SELECT COUNT(*) FROM leads WHERE id > " . $seenLeadNav)->fetchColumn();

echo json_encode([
    'ok'         => true,
    'new_msg'    => (int)$msg['c'],
    'new_conv'   => (int)$conv['c'],
    'new_lead'   => (int)$lead['c'],
    'max_msg'    => (int)$msg['max_id'] ?: $sinceMsg,
    'max_conv'   => (int)$conv['max_id'] ?: $sinceConv,
    'max_lead'   => (int)$lead['max_id'] ?: $sinceLead,
    'preview'    => $preview ? [
        'cid'  => (int)$preview['cid'],
        'name' => (string)($preview['name'] ?: 'Visitor'),
        'body' => mb_substr((string)$preview['body'], 0, 140),
    ] : null,
    'lead_preview' => $leadPreview ? [
        'email' => (string)($leadPreview['email'] ?: ($leadPreview['name'] ?: 'Website lead')),
        'phone' => (string)($leadPreview['phone'] ?? ''),
    ] : null,
    'unread_chat' => $unreadChat,
    'unread_lead' => $unreadLead,
]);
