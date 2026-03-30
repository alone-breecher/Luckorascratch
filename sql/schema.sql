-- ============================================================
-- WalletApp - Clean Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS walletapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE walletapp;

-- -------------------------------------------------------
-- USERS
-- -------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    phone         VARCHAR(20)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    balance       DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    referral_code VARCHAR(12)  NOT NULL UNIQUE,
    referred_by   INT UNSIGNED NULL,
    agent_level   TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- 0=user,1=agent,2=super-agent
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- WALLET TRANSACTIONS  (every balance movement recorded)
-- -------------------------------------------------------
CREATE TABLE wallet_transactions (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    type          ENUM('deposit','withdrawal','transfer_in','transfer_out',
                       'commission','referral_bonus','admin_credit','admin_debit')
                  NOT NULL,
    amount        DECIMAL(18,2) NOT NULL,            -- always positive
    fee           DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    balance_after DECIMAL(18,2) NOT NULL,
    ref_id        BIGINT UNSIGNED NULL,              -- links paired transfer rows
    note          VARCHAR(255)  NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- DEPOSITS
-- -------------------------------------------------------
CREATE TABLE deposits (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    amount        DECIMAL(18,2) NOT NULL,
    method        VARCHAR(50)  NOT NULL,             -- UPI, bank, USDT…
    txn_reference VARCHAR(100) NOT NULL,
    proof_url     VARCHAR(255) NULL,
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note    VARCHAR(255) NULL,
    requested_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actioned_at   DATETIME NULL,
    actioned_by   INT UNSIGNED NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id),
    FOREIGN KEY (actioned_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- WITHDRAWALS
-- -------------------------------------------------------
CREATE TABLE withdrawals (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    amount        DECIMAL(18,2) NOT NULL,
    fee           DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    net_amount    DECIMAL(18,2) NOT NULL,
    method        VARCHAR(50)  NOT NULL,
    account_detail VARCHAR(255) NOT NULL,            -- JSON: bank/UPI/USDT details
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note    VARCHAR(255) NULL,
    requested_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actioned_at   DATETIME NULL,
    actioned_by   INT UNSIGNED NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id),
    FOREIGN KEY (actioned_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- USER-TO-USER TRANSFERS
-- -------------------------------------------------------
CREATE TABLE transfers (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id     INT UNSIGNED NOT NULL,
    receiver_id   INT UNSIGNED NOT NULL,
    amount        DECIMAL(18,2) NOT NULL,
    fee           DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    note          VARCHAR(255)  NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- AGENT COMMISSION LOG
-- -------------------------------------------------------
CREATE TABLE commissions (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id      INT UNSIGNED NOT NULL,
    from_user_id  INT UNSIGNED NOT NULL,
    source_type   ENUM('deposit','withdrawal','transfer') NOT NULL,
    source_id     INT UNSIGNED NOT NULL,
    rate          DECIMAL(5,2) NOT NULL,             -- percentage applied
    amount        DECIMAL(18,2) NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id)     REFERENCES users(id),
    FOREIGN KEY (from_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- REFERRAL BONUS LOG
-- -------------------------------------------------------
CREATE TABLE referral_bonuses (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referrer_id    INT UNSIGNED NOT NULL,
    referee_id     INT UNSIGNED NOT NULL,
    trigger_event  ENUM('registration','first_deposit') NOT NULL,
    amount         DECIMAL(18,2) NOT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (referrer_id) REFERENCES users(id),
    FOREIGN KEY (referee_id)  REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- ADMIN USERS  (separate table, no mixing with regular users)
-- -------------------------------------------------------
CREATE TABLE admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('superadmin','finance','support') NOT NULL DEFAULT 'support',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- CONFIGURATION  (all percentages / limits editable by admin)
-- -------------------------------------------------------
CREATE TABLE config (
    cfg_key       VARCHAR(80)  PRIMARY KEY,
    cfg_value     VARCHAR(255) NOT NULL,
    description   VARCHAR(255) NULL,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default configuration values
INSERT INTO config (cfg_key, cfg_value, description) VALUES
('transfer_fee_pct',        '2.00',   'User-to-user transfer fee %'),
('withdrawal_fee_pct',      '1.50',   'Withdrawal fee %'),
('min_deposit',             '100',    'Minimum deposit amount'),
('max_deposit',             '500000', 'Maximum deposit amount'),
('min_withdrawal',          '200',    'Minimum withdrawal amount'),
('max_withdrawal',          '100000', 'Maximum withdrawal per request'),
('min_transfer',            '10',     'Minimum transfer amount'),
('max_transfer',            '50000',  'Maximum transfer per transaction'),
('referral_reg_bonus',      '0',      'Bonus paid to referrer on registration (0=off)'),
('referral_deposit_bonus',  '50',     'Bonus paid to referrer on referee first deposit'),
('agent_l1_deposit_pct',    '2.00',   'Level-1 agent commission on referred user deposit'),
('agent_l2_deposit_pct',    '1.00',   'Level-2 agent commission on referred user deposit'),
('agent_l1_withdraw_pct',   '1.00',   'Level-1 agent commission on referred user withdrawal'),
('agent_l2_withdraw_pct',   '0.50',   'Level-2 agent commission on referred user withdrawal'),
('agent_l1_transfer_pct',   '0.50',   'Level-1 agent commission on referred user transfer'),
('agent_l2_transfer_pct',   '0.25',   'Level-2 agent commission on referred user transfer'),
('site_name',               'WalletApp', 'Site display name'),
('maintenance_mode',        '0',      '1 = site in maintenance');

-- Default superadmin  (password: Admin@1234  — CHANGE IMMEDIATELY)
INSERT INTO admins (username, password_hash, role) VALUES
('superadmin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');
