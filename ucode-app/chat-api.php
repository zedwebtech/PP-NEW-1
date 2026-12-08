<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/capture.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/assign.php';

cors();
header('Content-Type: application/json');

function json_out($data): void { echo json_encode($data); exit; }

function conv_messages(PDO $db, int $cid): array
{
    $st = $db->prepare('SELECT id, sender, body, created_at FROM messages WHERE conversation_id = :c ORDER BY id ASC');
    $st->execute([':c' => $cid]);
    return $st->fetchAll();
}

function conv_by_id(PDO $db, int $cid): ?array
{
    $st = $db->prepare('SELECT * FROM conversations WHERE id = :c');
    $st->execute([':c' => $cid]);
    $r = $st->fetch();
    return $r ?: null;
}

function add_message(PDO $db, int $cid, string $sender, string $body): void
{
    $st = $db->prepare('INSERT INTO messages (conversation_id, sender, body, created_at) VALUES (:c,:s,:b,:t)');
    $st->execute([':c' => $cid, ':s' => $sender, ':b' => $body, ':t' => gmdate('c')]);
    $db->prepare('UPDATE conversations SET updated_at = :u, status = "open" WHERE id = :c')
       ->execute([':u' => gmdate('c'), ':c' => $cid]);
}

$db = get_db();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Auth: same-origin (no code) allowed. Cross-domain requires the universal code + a registered domain.
$code = trim($_POST['code'] ?? $_GET['code'] ?? ($_SERVER['HTTP_X_UNIVERSAL_CODE'] ?? ''));
$apiKey = $_POST['key'] ?? $_GET['key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
if ($code !== '') {
    if ($code !== universal_code()) { http_response_code(403); json_out(['ok' => false, 'error' => 'Invalid universal code']); }
    $reqDomain = $_POST['domain'] ?? $_GET['domain'] ?? '';
    if ($reqDomain === '') {
        $src = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
        $reqDomain = $src !== '' ? (parse_url($src, PHP_URL_HOST) ?: '') : '';
    }
    $site = site_by_domain($reqDomain);
    if (!$site) { http_response_code(403); json_out(['ok' => false, 'error' => 'Domain not connected']); }
    touch_site((int)$site['id']);
} elseif ($apiKey !== '') {
    $keySite = site_by_key($apiKey);
    if (!$keySite) { http_response_code(403); json_out(['ok' => false, 'error' => 'Invalid API key']); }
    touch_site((int)$keySite['id']);
}

if ($action === 'start') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $issue = trim($_POST['issue'] ?? '');
    $page  = trim($_POST['page'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $issue === '') {
        http_response_code(422);
        json_out(['ok' => false, 'error' => 'Please provide your name, a valid email, phone number and a short note about your issue.']);
    }

    $ctx = capture_visitor($page);
    $conv = array_merge($ctx, [
        'name' => $name, 'email' => $email, 'phone' => $phone,
        'source' => 'chat', 'created_at' => gmdate('c'),
    ]);
    $cid = insert_conversation($db, $conv);

    // Seed the thread: greeting + the issue the visitor described.
    add_message($db, $cid, 'agent', setting_or_default('welcome_message'));
    add_message($db, $cid, 'customer', $issue);

    // Email the registered support address with the full chat lead + issue.
    $html = notification_email_html(
        'New Lead — ' . setting('company_name', 'U Code'),
        ['Customer' => $name, 'Email' => $email, 'Phone' => $phone, 'Issue' => $issue],
        device_location_rows($conv)
    );
    notify_admin($html, 'lead');

    json_out(['ok' => true, 'cid' => $cid, 'messages' => conv_messages($db, $cid)]);
}

if ($action === 'continue') {
    $cid = (int)($_POST['cid'] ?? 0);
    $conv = $cid > 0 ? conv_by_id($db, $cid) : null;
    if (!$conv) { http_response_code(404); json_out(['ok' => false, 'gone' => true, 'error' => 'Conversation not found.']); }

    // Pull the issue the visitor described (first customer message).
    $issue = '';
    foreach (conv_messages($db, $cid) as $m) {
        if ($m['sender'] === 'customer') { $issue = $m['body']; break; }
    }

    $ack = ai_ack((string)$conv['name'], $issue, setting('company_name', 'U Code'), setting_or_default('chat_message'));
    add_message($db, $cid, 'agent', $ack);
    // Record the visitor's choice so it's clear in the admin Chat list.
    $db->prepare('UPDATE conversations SET is_callback = 0 WHERE id = :c')->execute([':c' => $cid]);

    // Notify the registered support address that the visitor chose to continue the live chat.
    $html = notification_email_html(
        'Live Chat Started — ' . setting('company_name', 'U Code'),
        ['Customer' => $conv['name'], 'Email' => $conv['email'], 'Phone' => $conv['phone'], 'Choice' => 'Continue with the chat', 'Issue' => $issue],
        device_location_rows($conv)
    );
    notify_admin($html, 'chat');

    json_out(['ok' => true, 'messages' => conv_messages($db, $cid)]);
}

if ($action === 'callback') {
    $cid = (int)($_POST['cid'] ?? 0);
    $conv = $cid > 0 ? conv_by_id($db, $cid) : null;
    if (!$conv) { http_response_code(404); json_out(['ok' => false, 'gone' => true, 'error' => 'Conversation not found.']); }

    $phone = trim(setting('support_phone'));
    if ($phone === '') $phone = '+1 (555) 123-4567';
    $msg = 'Thanks for requesting a call back! One of our agents will call you back shortly. '
        . 'You can also reach us right now at ' . $phone . '.';
    add_message($db, $cid, 'agent', $msg);
    // Mark this conversation as a call-back request (surfaced in the admin Chat list).
    $db->prepare('UPDATE conversations SET is_callback = 1 WHERE id = :c')->execute([':c' => $cid]);

    // Notify the support inbox of the call-back request.
    $html = notification_email_html(
        'Call Back Requested — ' . setting('company_name', 'U Code'),
        ['Customer' => $conv['name'], 'Email' => $conv['email'], 'Phone' => $conv['phone'], 'Request' => 'Visitor requested a call back'],
        device_location_rows($conv)
    );
    notify_admin($html, 'chat');

    json_out(['ok' => true, 'phone' => $phone, 'messages' => conv_messages($db, $cid)]);
}

if ($action === 'message') {
    $cid = (int)($_POST['cid'] ?? 0);
    $body = trim($_POST['body'] ?? '');
    if ($cid <= 0 || $body === '') { http_response_code(422); json_out(['ok' => false, 'error' => 'Empty message.']); }

    $conv = conv_by_id($db, $cid);
    if (!$conv) { http_response_code(404); json_out(['ok' => false, 'gone' => true, 'error' => 'Conversation not found.']); }

    add_message($db, $cid, 'customer', $body);

    // Notify the support inbox of the new message.
    $html = notification_email_html(
        'New Chat Message — ' . setting('company_name', 'U Code'),
        ['Customer' => $conv['name'], 'Email' => $conv['email'], 'Phone' => $conv['phone'], 'Message' => $body],
        device_location_rows($conv)
    );
    notify_admin($html, 'chat');

    json_out(['ok' => true, 'messages' => conv_messages($db, $cid)]);
}

if ($action === 'poll') {
    $cid = (int)($_GET['cid'] ?? 0);
    // If the conversation no longer exists (expired/reset/other deployment), tell the
    // widget it's gone so it can restart the flow instead of showing a blank chat.
    if ($cid <= 0 || !conv_by_id($db, $cid)) json_out(['ok' => false, 'gone' => true, 'messages' => []]);
    json_out(['ok' => true, 'messages' => conv_messages($db, $cid)]);
}

http_response_code(400);
json_out(['ok' => false, 'error' => 'Unknown action']);
