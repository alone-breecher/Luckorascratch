<?php
/**
 * Database connection (PDO) + config loader
 * Edit DB_* constants to match your server.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'walletapp');
define('DB_USER', 'walletapp_user');   // create a dedicated DB user, NOT root
define('DB_PASS', 'StrongPass@123');
define('DB_CHARSET', 'utf8mb4');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Return a single config value (cached per request) */
function cfg(string $key, string $default = ''): string {
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $st = db()->prepare('SELECT cfg_value FROM config WHERE cfg_key = ?');
        $st->execute([$key]);
        $row = $st->fetch();
        $cache[$key] = $row ? $row['cfg_value'] : $default;
    }
    return $cache[$key];
}
