<?php
/**
 * WordPress settings kept in git, the same on every server. What belongs to the server (the database,
 * the address, the keys) is in config.php next to this file, written by the hosting panel.
 */
require __DIR__ . '/config.php';

// Settings kept in git.
define('WP_POST_REVISIONS', 10);
define('AUTOSAVE_INTERVAL', 120);

/* That's all, stop editing! Happy publishing. */

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/public/');
}
require_once ABSPATH . 'wp-settings.php';
