-- ============================================================
-- Scratch Card Module — run AFTER schema.sql
-- ============================================================
USE walletapp;

CREATE TABLE IF NOT EXISTS scratch_games (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED    NOT NULL,
    bet_amount  DECIMAL(18,2)   NOT NULL,
    win_amount  DECIMAL(18,2)   NOT NULL DEFAULT 0.00,
    result      ENUM('lose','small_win','medium_win','jackpot') NOT NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user  (user_id),
    INDEX idx_time  (created_at)
) ENGINE=InnoDB;

-- Add scratch config keys (safe defaults)
INSERT IGNORE INTO config (cfg_key, cfg_value, description) VALUES
('scratch_enabled',          '1',     '1 = game active, 0 = disabled'),
('scratch_cost',             '10',    'Fixed cost per scratch card play'),
('scratch_lose_pct',         '60',    'Probability % for lose result'),
('scratch_small_win_pct',    '30',    'Probability % for small win'),
('scratch_medium_win_pct',   '9',     'Probability % for medium win'),
('scratch_jackpot_pct',      '1',     'Probability % for jackpot'),
('scratch_small_win_min',    '15',    'Small win — minimum reward'),
('scratch_small_win_max',    '30',    'Small win — maximum reward'),
('scratch_medium_win_min',   '50',    'Medium win — minimum reward'),
('scratch_medium_win_max',   '150',   'Medium win — maximum reward'),
('scratch_jackpot_min',      '500',   'Jackpot — minimum reward'),
('scratch_jackpot_max',      '2000',  'Jackpot — maximum reward'),
('scratch_daily_limit',      '10',    'Max plays per user per day (0 = unlimited)');
