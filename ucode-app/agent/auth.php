<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/settings.php';

function agent_login(string $email, string $password): bool
{
    $db = get_db();
    $st = $db->prepare('SELECT * FROM agents WHERE email = :e');
    $st->execute([':e' => strtolower(trim($email))]);
    $a = $st->fetch();
    if ($a && (int)$a['active'] === 1 && password_verify($password, $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['agent_id'] = (int)$a['id'];
        $_SESSION['agent_name'] = $a['name'];
        $db->prepare("UPDATE agents SET presence = 'online', last_seen = :t WHERE id = :i")
           ->execute([':t' => gmdate('c'), ':i' => (int)$a['id']]);
        return true;
    }
    return false;
}

function agent_logged_in(): bool
{
    return !empty($_SESSION['agent_id']);
}

function current_agent(): ?array
{
    if (!agent_logged_in()) return null;
    $st = get_db()->prepare('SELECT * FROM agents WHERE id = :i');
    $st->execute([':i' => (int)$_SESSION['agent_id']]);
    $a = $st->fetch();
    return $a ?: null;
}

function agent_require(): array
{
    $a = current_agent();
    if (!$a || (int)$a['active'] !== 1) {
        agent_logout();
        header('Location: login.php');
        exit;
    }
    return $a;
}

function agent_logout(): void
{
    unset($_SESSION['agent_id'], $_SESSION['agent_name']);
}
