<?php
/**
 * WordPress configuration, outside the web root (public/): WordPress looks one folder up for it.
 *
 * The panel writes the app's variables (database, URL, salts) to .env.php next to this file. On a
 * tenant's requests and commands, the tenant's own variables (its database, its URL) are already
 * set in the environment, and they win.
 */
$panel_env = is_file(__DIR__ . '/.env.php') ? (array) require __DIR__ . '/.env.php' : [];
$env = static function (string $key, ?string $default = null) use ($panel_env): ?string {
    $value = getenv($key);

    return $value !== false && $value !== '' ? $value : ($panel_env[$key] ?? $default);
};

/* Database: SQLite (this branch ships the SQLite Database Integration plugin and its drop-in,
   public/wp-content/db.php) when DB_ENGINE is sqlite, which the panel sets with DB_PATH, the file. */
if ($env('DB_ENGINE') === 'sqlite') {
    define('DB_ENGINE', 'sqlite');
    define('DB_PATH', $env('DB_PATH'));
}
define('DB_NAME', $env('DB_NAME', ''));
define('DB_USER', $env('DB_USER', ''));
define('DB_PASSWORD', $env('DB_PASSWORD', ''));
define('DB_HOST', $env('DB_HOST', '127.0.0.1'));
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
$table_prefix = 'wp_';

/* Keys and salts */
foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $salt) {
    define($salt, $env($salt, ''));
}

/* URLs: the site's own (each tenant's on its own hostnames) */
define('WP_HOME', $env('WP_HOME'));
define('WP_SITEURL', $env('WP_SITEURL', $env('WP_HOME')));
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

/* Code comes from git: no editing or installing plugins and themes from wp-admin */
define('WP_ENVIRONMENT_TYPE', $env('WP_ENVIRONMENT_TYPE', 'production'));
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);
define('WP_POST_REVISIONS', 5);

define('WP_DEBUG', false);

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/public/');
}
require_once ABSPATH . 'wp-settings.php';
