<?php
/**
 * Librarian role, two-factor authentication, partial payments + fine waivers, reservation expiry,
 * payment-gateway intents, password resets, API tokens and login rate limiting.
 */
$mysqlEngine = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'description' => 'Roles, 2FA, partial payments, waivers, reservation expiry, gateway intents, resets, API tokens, rate limits',
    'sqlite_fk_off' => true,

    'mysql' => [
        // roles: admin | librarian | member  (DROP CONSTRAINT needs MySQL 8.0.19+ / MariaDB 10.2+; older servers never enforced the CHECK)
        ['sql' => 'ALTER TABLE users DROP CONSTRAINT chk_users_role', 'optional' => true],
        ['sql' => "ALTER TABLE users ADD CONSTRAINT chk_users_role2 CHECK (role IN ('admin', 'librarian', 'member'))", 'optional' => true],
        'ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) NULL, ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0, '
            . 'ADD COLUMN totp_last_step BIGINT NOT NULL DEFAULT 0, ADD COLUMN recovery_codes TEXT NULL, ADD COLUMN locale VARCHAR(5) NULL',
        'ALTER TABLE loans ADD COLUMN fine_paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0, ADD COLUMN fine_waived DECIMAL(10,2) NOT NULL DEFAULT 0',
        'UPDATE loans SET fine_paid_amount = fine_amount WHERE fine_paid = 1',
        'ALTER TABLE reservations ADD COLUMN ready_at DATETIME NULL, ADD COLUMN cancel_reason VARCHAR(20) NULL',
        "UPDATE reservations SET ready_at = created_at WHERE status = 'ready'",
        "CREATE TABLE IF NOT EXISTS fine_adjustments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, loan_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
            amount DECIMAL(10,2) NOT NULL, reason VARCHAR(255) NOT NULL, created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL,
            INDEX idx_adj_loan (loan_id),
            CONSTRAINT fk_adj_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
        ) $mysqlEngine",
        "CREATE TABLE IF NOT EXISTS payment_intents (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, loan_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
            provider VARCHAR(20) NOT NULL, provider_ref VARCHAR(120) NOT NULL UNIQUE, amount DECIMAL(10,2) NOT NULL, payment_id INT UNSIGNED NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL, completed_at DATETIME NULL,
            INDEX idx_pi_loan (loan_id),
            CONSTRAINT fk_pi_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
        ) $mysqlEngine",
        "CREATE TABLE IF NOT EXISTS rate_limits (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, bucket VARCHAR(40) NOT NULL, subject VARCHAR(190) NOT NULL, created_at INT UNSIGNED NOT NULL,
            INDEX idx_rl (bucket, subject, created_at)
        ) $mysqlEngine",
        "CREATE TABLE IF NOT EXISTS password_resets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL,
            CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) $mysqlEngine",
        "CREATE TABLE IF NOT EXISTS api_tokens (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, name VARCHAR(80) NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE, last_used_at DATETIME NULL, created_at DATETIME NOT NULL,
            expires_at DATETIME NULL, revoked_at DATETIME NULL,
            CONSTRAINT fk_tok_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) $mysqlEngine",
    ],

    'sqlite' => [
        // SQLite cannot alter a CHECK constraint, so the users table is rebuilt (the documented 12-step procedure)
        "CREATE TABLE users_new (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name      TEXT    NOT NULL,
            email          TEXT    NOT NULL UNIQUE,
            phone          TEXT,
            password_hash  TEXT    NOT NULL,
            role           TEXT    NOT NULL DEFAULT 'member' CHECK (role IN ('admin', 'librarian', 'member')),
            is_active      INTEGER NOT NULL DEFAULT 1,
            created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
            totp_secret    TEXT,
            totp_enabled   INTEGER NOT NULL DEFAULT 0,
            totp_last_step INTEGER NOT NULL DEFAULT 0,
            recovery_codes TEXT,
            locale         TEXT
        )",
        'INSERT INTO users_new (id, full_name, email, phone, password_hash, role, is_active, created_at) '
            . 'SELECT id, full_name, email, phone, password_hash, role, is_active, created_at FROM users',
        'DROP TABLE users',
        'ALTER TABLE users_new RENAME TO users',
        'ALTER TABLE loans ADD COLUMN fine_paid_amount REAL NOT NULL DEFAULT 0',
        'ALTER TABLE loans ADD COLUMN fine_waived REAL NOT NULL DEFAULT 0',
        'UPDATE loans SET fine_paid_amount = fine_amount WHERE fine_paid = 1',
        'ALTER TABLE reservations ADD COLUMN ready_at TEXT',
        'ALTER TABLE reservations ADD COLUMN cancel_reason TEXT',
        "UPDATE reservations SET ready_at = created_at WHERE status = 'ready'",
        'CREATE TABLE IF NOT EXISTS fine_adjustments (
            id INTEGER PRIMARY KEY AUTOINCREMENT, loan_id INTEGER NOT NULL REFERENCES loans(id), user_id INTEGER NOT NULL,
            amount REAL NOT NULL, reason TEXT NOT NULL, created_by INTEGER, created_at TEXT NOT NULL
        )',
        "CREATE TABLE IF NOT EXISTS payment_intents (
            id INTEGER PRIMARY KEY AUTOINCREMENT, loan_id INTEGER NOT NULL REFERENCES loans(id), user_id INTEGER NOT NULL,
            provider TEXT NOT NULL, provider_ref TEXT NOT NULL UNIQUE, amount REAL NOT NULL, payment_id INTEGER,
            status TEXT NOT NULL DEFAULT 'pending', created_at TEXT NOT NULL, completed_at TEXT
        )",
        'CREATE TABLE IF NOT EXISTS rate_limits (
            id INTEGER PRIMARY KEY AUTOINCREMENT, bucket TEXT NOT NULL, subject TEXT NOT NULL, created_at INTEGER NOT NULL
        )',
        'CREATE INDEX IF NOT EXISTS idx_rl ON rate_limits(bucket, subject, created_at)',
        'CREATE TABLE IF NOT EXISTS password_resets (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            token_hash TEXT NOT NULL UNIQUE, expires_at TEXT NOT NULL, used_at TEXT, created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS api_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            name TEXT NOT NULL, token_hash TEXT NOT NULL UNIQUE, last_used_at TEXT, created_at TEXT NOT NULL,
            expires_at TEXT, revoked_at TEXT
        )',
    ],
];
