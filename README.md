# WordPress test app, single site, standard layout, its own wp-config.php

- `public/`: the web root, WordPress as it ships, with `wp-content/` (plugins, themes, mu-plugins).
- `wp-config.php`: kept in git, outside the web root. It loads `config.php` next to it, which the
  hosting panel writes (the database, the address, the keys). Edit that on the app's Config page.
- `public/wp-content/uploads` and `public/wp-content/cache` are kept between releases by the panel.
