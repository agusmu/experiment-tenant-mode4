# WordPress test app, single site, standard layout

- `public/`: the web root, WordPress as it ships, with `wp-content/` (plugins, themes, mu-plugins).
- No `wp-config.php` in git: the hosting panel writes one outside the web root (one folder above
  `public/`, where WordPress looks) and links it into each release. Edit it on the app's Config page.
- `public/wp-content/uploads` and `public/wp-content/cache` are kept between releases by the panel.

Branch `wordpress-own-config` has its own `wp-config.php`, which loads the panel's `config.php`.
