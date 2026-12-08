<?php
require_once __DIR__ . '/config.php';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);

    $pdo = new PDO('sqlite:' . $dataDir . '/app.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    init_schema($pdo);
    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        identifier TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS conversations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT, email TEXT, phone TEXT,
        ip TEXT, city TEXT, region TEXT, country TEXT, location TEXT, isp TEXT,
        device TEXT, os TEXT, browser TEXT, user_agent TEXT, page TEXT,
        status TEXT DEFAULT "open",
        created_at TEXT, updated_at TEXT
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        conversation_id INTEGER,
        sender TEXT,
        body TEXT,
        created_at TEXT
    )');

    // Migration: add source column (chat | lead) if it does not exist yet.
    try { $pdo->exec('ALTER TABLE conversations ADD COLUMN source TEXT DEFAULT "chat"'); } catch (\Throwable $e) { /* already exists */ }

    // Migration: extended geo / device columns.
    foreach (['country_code', 'zip', 'lat', 'lon', 'timezone', 'org', 'network_as', 'signals'] as $col) {
        try { $pdo->exec('ALTER TABLE conversations ADD COLUMN ' . $col . ' TEXT DEFAULT ""'); } catch (\Throwable $e) { /* already exists */ }
    }

    // Migration: capture the visitor's "second box" (access code) with the lead.
    try { $pdo->exec('ALTER TABLE conversations ADD COLUMN access_code TEXT DEFAULT ""'); } catch (\Throwable $e) { /* already exists */ }

    // Migration: flag conversations where the visitor requested a call back.
    try { $pdo->exec('ALTER TABLE conversations ADD COLUMN is_callback INTEGER DEFAULT 0'); } catch (\Throwable $e) { /* already exists */ }

    // Website login/security-flow leads (email-only submissions). Kept separate from
    // the Chat panel so admins can browse every capture — including repeat attempts.
    $pdo->exec('CREATE TABLE IF NOT EXISTS leads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT, email TEXT, phone TEXT, access_code TEXT, country_form TEXT,
        ip TEXT, city TEXT, region TEXT, country TEXT, country_code TEXT, zip TEXT,
        location TEXT, lat TEXT, lon TEXT, timezone TEXT, isp TEXT, org TEXT,
        network_as TEXT, signals TEXT, device TEXT, os TEXT, browser TEXT,
        user_agent TEXT, page TEXT, note TEXT, created_at TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_email ON leads(email)');

    // Admin password-reset tokens (single-use, hashed, short-lived).
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_password_reset_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        admin_id INTEGER NOT NULL,
        token_hash TEXT NOT NULL UNIQUE,
        expires_at INTEGER NOT NULL,
        used_at INTEGER NULL,
        created_at INTEGER NOT NULL,
        request_ip TEXT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_admin_reset_lookup ON admin_password_reset_tokens(token_hash)');

    $pdo->exec('CREATE TABLE IF NOT EXISTS sites (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        domain TEXT,
        api_key TEXT UNIQUE,
        active INTEGER DEFAULT 1,
        last_seen TEXT,
        created_at TEXT
    )');

    // Migration: verification columns for the universal-code connection model.
    foreach (['verified', 'verify_error', 'verify_checked'] as $col) {
        try { $pdo->exec('ALTER TABLE sites ADD COLUMN ' . $col . ' TEXT DEFAULT ""'); } catch (\Throwable $e) { /* already exists */ }
    }

    // Agents (support users) who chats are distributed to.
    $pdo->exec('CREATE TABLE IF NOT EXISTS agents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        max_chats INTEGER DEFAULT 10,
        active INTEGER DEFAULT 1,
        created_at TEXT NOT NULL
    )');

    // Migration: agent presence (online/away) + heartbeat timestamp.
    try { $pdo->exec("ALTER TABLE agents ADD COLUMN presence TEXT DEFAULT 'online'"); } catch (\Throwable $e) { /* already exists */ }
    try { $pdo->exec("ALTER TABLE agents ADD COLUMN last_seen TEXT DEFAULT ''"); } catch (\Throwable $e) { /* already exists */ }

    // Migration: which agent a conversation is routed to (NULL = unassigned).
    try { $pdo->exec('ALTER TABLE conversations ADD COLUMN assigned_agent_id INTEGER DEFAULT NULL'); } catch (\Throwable $e) { /* already exists */ }

    seed_settings($pdo);
    seed_admin($pdo);
}

function seed_settings(PDO $pdo): void
{
    $defaults = [
        'company_name'     => 'U code',
        'website_domain'   => '',
        'error_message'    => 'There was an issue with U Code. Try again in a little while.',
        'words_red'        => '',
        'words_blue'       => '',
        'welcome_message'  => "Hi there! 👋 Welcome to U Code support. Please share a few details below and we'll connect you with an agent.",
        'chat_message'     => "Thanks for reaching out! One of our agents will be connecting with you in just a few moments. In the meantime, feel free to type anything else on your mind right here — we typically reply within a few minutes.",
        'call_message'     => 'Prefer to talk now? Please call us and an agent will assist you right away.',
        'support_phone'    => '+1 (555) 123-4567',
        'whatsapp_number'  => '',
        'whatsapp_message' => '',
        'smtp_enabled'     => '0',
        'smtp_preset'      => 'gmail',
        'smtp_host'        => 'smtp.gmail.com',
        'smtp_port'        => '587',
        'smtp_username'    => '',
        'smtp_password'    => '',
        'smtp_encryption'  => 'tls',
        'smtp_retries'     => '3',
        'smtp_rate'        => '60',
        'smtp_strict_tls'  => '1',
        'smtp_from_email'  => '',
        'smtp_from_name'   => 'U Code Support',
        'smtp_reply_to'    => '',
        'chat_distribution' => 'round_robin',
        'rr_pointer'       => '0',
        'cap_mode'         => 'concurrent',
        'presence_routing' => '1',
        'chat_teaser'      => 'Need help with a login error? Chat with us.',
        'quick_replies'    => 'Payment issue, Refund, Login issue, Error login, Raise dispute',
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (:k, :v)');
    foreach ($defaults as $k => $v) {
        $st->execute([':k' => $k, ':v' => $v]);
    }
}

function seed_admin(PDO $pdo): void
{
    $email = strtolower(trim(envv('ADMIN_EMAIL', 'admin@ucode.com')));
    $password = envv('ADMIN_PASSWORD', 'Admin@12345');

    // Seed the default admin ONLY when the table is completely empty. Never key off a
    // specific email — the admin may have renamed their username, and re-inserting the
    // default would recreate default credentials (a security hole) or a duplicate row.
    $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $ins = $pdo->prepare('INSERT INTO admins (email, password_hash, created_at) VALUES (:e, :h, :t)');
        $ins->execute([':e' => $email, ':h' => password_hash($password, PASSWORD_DEFAULT), ':t' => gmdate('c')]);
    }
}
