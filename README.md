# WordPress, standard layout

- `public/`: the web root, WordPress as it ships, with `wp-content/` (plugins, themes, mu-plugins).
- `wp-config.php`: outside the web root. It reads the panel's variables from `.env.php`.
- `public/wp-content/uploads` and `public/wp-content/cache` are kept between releases by the panel.

## SQLite (branch standard-sqlite)

This branch runs on SQLite instead of MySQL: it ships the [SQLite Database Integration](https://wordpress.org/plugins/sqlite-database-integration/) plugin (3.2.1) and its drop-in, `public/wp-content/db.php`. Choose SQLite as the database when you create the app; the panel sets `DB_ENGINE=sqlite` and `DB_PATH`, which `wp-config.php` reads.
