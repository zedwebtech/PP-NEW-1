-- =========================================================================
--  U code — SQLite schema & data-management script
--
--  Purpose
--  -------
--  Use this file to (re)create the app database from scratch OR to erase
--  data selectively (chats, leads, users, sites) without touching config.
--
--  How to use (from the project root)
--  ----------------------------------
--   1) Full reset (drops everything, recreates schema, keeps default admin):
--      rm -f data/app.db && sqlite3 data/app.db < schema.sql
--
--   2) Erase data only (keeps tables and settings), while the app is stopped:
--      sqlite3 data/app.db "DELETE FROM messages; DELETE FROM conversations;"
--
--   3) Peek at the data:
--      sqlite3 data/app.db ".tables"
--      sqlite3 data/app.db "SELECT id, name, email, phone, created_at FROM conversations;"
--
--  Notes
--  -----
--  * The default admin (admin@ucode.com / Admin@12345) is re-seeded by the
--    PHP app the next time it boots — this file does not store a hash.
--  * Settings are re-seeded automatically by config/db.php on first boot.
-- =========================================================================

PRAGMA foreign_keys = OFF;

-- ---------- DROP (safe if fresh) -----------------------------------------
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS conversations;
DROP TABLE IF EXISTS sites;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admins;

-- ---------- USERS (website signups) --------------------------------------
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    identifier    TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL
);

-- ---------- ADMINS (admin panel accounts) --------------------------------
CREATE TABLE admins (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL
);

-- ---------- SETTINGS (Company info, SMTP, messages, ...) -----------------
CREATE TABLE settings (
    key   TEXT PRIMARY KEY,
    value TEXT
);

-- ---------- CONVERSATIONS (chats + captured leads) -----------------------
CREATE TABLE conversations (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT,
    email         TEXT,
    phone         TEXT,
    ip            TEXT,
    city          TEXT,
    region        TEXT,
    country       TEXT,
    country_code  TEXT DEFAULT "",
    zip           TEXT DEFAULT "",
    location      TEXT,
    lat           TEXT DEFAULT "",
    lon           TEXT DEFAULT "",
    timezone      TEXT DEFAULT "",
    isp           TEXT,
    org           TEXT DEFAULT "",
    network_as    TEXT DEFAULT "",
    signals       TEXT DEFAULT "",
    device        TEXT,
    os            TEXT,
    browser       TEXT,
    user_agent    TEXT,
    page          TEXT,
    source        TEXT DEFAULT "chat",   -- "chat" | "lead"
    access_code   TEXT DEFAULT "",       -- what the visitor typed in the 2nd login box
    is_callback   INTEGER DEFAULT 0,     -- 1 = visitor asked for a call back
    status        TEXT DEFAULT "open",
    created_at    TEXT,
    updated_at    TEXT
);

CREATE INDEX idx_conversations_created_at ON conversations(created_at);
CREATE INDEX idx_conversations_source     ON conversations(source);

-- ---------- MESSAGES (thread inside each conversation) -------------------
CREATE TABLE messages (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    conversation_id INTEGER NOT NULL,
    sender          TEXT,                -- "customer" | "agent" | "system"
    body            TEXT,
    created_at      TEXT
);

CREATE INDEX idx_messages_conversation ON messages(conversation_id);

-- ---------- SITES (connected main-website packages) ----------------------
CREATE TABLE sites (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    name           TEXT,
    domain         TEXT,
    api_key        TEXT UNIQUE,
    active         INTEGER DEFAULT 1,
    last_seen      TEXT,
    verified       TEXT DEFAULT "",
    verify_error   TEXT DEFAULT "",
    verify_checked TEXT DEFAULT "",
    created_at     TEXT
);

-- =========================================================================
-- Handy management snippets (uncomment the block you want to run manually).
-- =========================================================================

-- Erase ALL chats and leads (keeps settings, users, admins, sites):
--   DELETE FROM messages;
--   DELETE FROM conversations;
--   DELETE FROM sqlite_sequence WHERE name IN ('messages','conversations');

-- Erase LEADS only (keep live chats):
--   DELETE FROM messages
--     WHERE conversation_id IN (SELECT id FROM conversations WHERE source = 'lead');
--   DELETE FROM conversations WHERE source = 'lead';

-- Erase CHATS only (keep leads):
--   DELETE FROM messages
--     WHERE conversation_id IN (SELECT id FROM conversations WHERE source = 'chat');
--   DELETE FROM conversations WHERE source = 'chat';

-- Erase a single conversation by id (replace 123):
--   DELETE FROM messages WHERE conversation_id = 123;
--   DELETE FROM conversations WHERE id = 123;

-- Erase everything (nuclear — settings + admins will re-seed on next boot):
--   DELETE FROM messages;
--   DELETE FROM conversations;
--   DELETE FROM users;
--   DELETE FROM sites;
--   DELETE FROM settings;
--   DELETE FROM admins;
--   DELETE FROM sqlite_sequence;
