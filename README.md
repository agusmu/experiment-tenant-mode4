# TanStack Start test app (tenant sites only, shared code, a separate database each)

Test app for the control panel: `/` shows which site answered and which database it used, `/visit` the same as JSON:

```json
{"stack":"tanstack","tenancy":"tenants","site":"main site","tenant":null,"engine":"mariadb","database":"…","visits":3,"rowsInDatabase":3}
```

- **The site**: every site (the app's own and each tenant's) is found the same way, by the request's hostname in the panel's files (`$APP_SHARED/hosts/<host>/config.json`); a hostname with no site gets a 503. Without tenants it is the main site.
- **The database**: the site's (from its `config.json`), else, without tenants, the app's (`DATABASE_URL`). MariaDB, PostgreSQL and SQLite all work (`mysql2`, `pg`, `node:sqlite`); the `visits` table is made on the first request.
- With one shared database, each row carries its tenant and `visits` counts that site's own rows.
