-- Run this after schema.sql if you haven't already
USE walletapp;

CREATE TABLE IF NOT EXISTS rate_limits (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action_key VARCHAR(120) NOT NULL,
    hit_time   INT UNSIGNED NOT NULL,
    INDEX idx_key_time (action_key, hit_time)
) ENGINE=InnoDB;
