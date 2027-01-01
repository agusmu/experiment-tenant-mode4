# Laravel test app (tenant sites only, shared code, a separate database each)

Test app for the control panel: `/` and `/visit` answer with the site (the tenant, by hostname from `shared/hosts/<host>/config.json`, the same for the app's own site; a hostname with no site gets a 503) and the database it used, and count visits there. The panel's default tenant deploy command (`php artisan migrate --force`) migrates each tenant's database.
