# WordPress, standard layout

- `public/`: the web root, WordPress as it ships, with `wp-content/` (plugins, themes, mu-plugins).
- `wp-config.php`: outside the web root. It reads the panel's variables from `.env.php`.
- `public/wp-content/uploads` and `public/wp-content/cache` are kept between releases by the panel.
