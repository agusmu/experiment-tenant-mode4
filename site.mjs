// What a request to this test app is: which site answered (the app's own, or a tenant site found by
// its hostname in the files the control panel writes), which database it used, and how many visits
// that database holds. No ORM: the drivers only (node:sqlite is built into Node 22+).
import { existsSync, readFileSync } from 'node:fs';
import { basename } from 'node:path';

/**
 * The site of a hostname, from the files the control panel writes: shared/hosts/<host>/config.json
 * (the app's own site or a tenant site, found the same way). An app without tenants has no site
 * folders: its one site, with the .env's database. With tenants, a hostname with no site is null
 * (answered with a 503): never another site.
 */
export function siteFor(host) {
  const shared = process.env.APP_SHARED;
  if (!shared || !existsSync(`${shared}/hosts`)) {
    return { site: 'app', id: null, name: 'main site', database: null };
  }
  const name = String(host || '').toLowerCase().replace(/:\d+$/, '');
  if (!/^[a-z0-9-]+(\.[a-z0-9-]+)*$/.test(name)) {
    return null;
  }
  const file = `${shared}/hosts/${name}/config.json`;
  return existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')) : null;
}

/** How to reach a database: the site's (config.json), else (no tenants) the .env's (DATABASE_URL). */
function connectionFor(site) {
  const db = site?.database;
  if (db) {
    return db.engine === 'sqlite'
      ? { engine: 'sqlite', path: db.path }
      : { engine: db.engine, host: db.host, port: db.port, user: db.username, password: db.password, database: db.name };
  }
  const url = process.env.DATABASE_URL || '';
  if (url.startsWith('file:')) {
    return { engine: 'sqlite', path: url.slice(5) };
  }
  if (/^(postgres|postgresql|mysql|mariadb):\/\//.test(url)) {
    const u = new URL(url);
    return {
      engine: u.protocol.startsWith('postgres') ? 'postgres' : 'mariadb',
      host: u.hostname, port: Number(u.port) || undefined,
      user: decodeURIComponent(u.username), password: decodeURIComponent(u.password),
      database: decodeURIComponent(u.pathname.slice(1)),
    };
  }
  return null;
}

const Tables = {
  sqlite: 'CREATE TABLE IF NOT EXISTS visits (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id TEXT, created_at TEXT NOT NULL)',
  mariadb: 'CREATE TABLE IF NOT EXISTS visits (id BIGINT AUTO_INCREMENT PRIMARY KEY, tenant_id VARCHAR(64) NULL, created_at DATETIME NOT NULL)',
  postgres: 'CREATE TABLE IF NOT EXISTS visits (id BIGSERIAL PRIMARY KEY, tenant_id TEXT, created_at TIMESTAMPTZ NOT NULL)',
};

/** One connection per request, closed after: [query(sql, params) => rows, close, database name]. */
async function open(c) {
  if (c.engine === 'sqlite') {
    const { DatabaseSync } = await import('node:sqlite');
    const db = new DatabaseSync(c.path);
    return [async (sql, p = []) => (/^\s*select/i.test(sql) ? db.prepare(sql).all(...p) : (db.prepare(sql).run(...p), [])), async () => db.close(), basename(c.path)];
  }
  if (c.engine === 'postgres') {
    const { default: pg } = await import('pg');
    const client = new pg.Client({ host: c.host, port: c.port, user: c.user, password: c.password, database: c.database });
    await client.connect();
    let n = 0;
    return [async (sql, p = []) => (await client.query(sql.replace(/\?/g, () => `$${++n}`), p).finally(() => { n = 0; })).rows, () => client.end(), c.database];
  }
  const mysql = await import('mysql2/promise');
  const conn = await mysql.createConnection({ host: c.host, port: c.port, user: c.user, password: c.password, database: c.database });
  return [async (sql, p = []) => (await conn.query(sql, p))[0], () => conn.end(), c.database];
}

/**
 * Records a visit and reports it. With one shared database (app + tenants sharing it) every row
 * carries its tenant, and the count is that site's own; with a database each, the count is the
 * database's.
 */
export async function visit({ host, tenancy, stack }) {
  const site = siteFor(host);
  if (!site) {
    return { status: 503, error: 'No site for this hostname', host: String(host || '') };
  }
  const tenant = site.site === 'tenant' ? site : null;
  const out = {
    stack, tenancy,
    site: tenant ? tenant.name : 'main site',
    siteKey: site.id ?? null,
    tenant: tenant?.id ?? null,
    host: String(host || ''),
    node: process.version,
  };
  const c = connectionFor(site);
  if (!c) {
    return { ...out, database: null };
  }
  try {
    const [query, close, name] = await open(c);
    try {
      await query(Tables[c.engine]);
      await query('INSERT INTO visits (tenant_id, created_at) VALUES (?, ?)', [out.tenant, new Date().toISOString().slice(0, 19).replace('T', ' ')]);
      const mine = out.tenant === null
        ? await query('SELECT COUNT(*) AS n FROM visits WHERE tenant_id IS NULL')
        : await query('SELECT COUNT(*) AS n FROM visits WHERE tenant_id = ?', [out.tenant]);
      const all = await query('SELECT COUNT(*) AS n FROM visits');
      return { ...out, engine: c.engine, database: name, visits: Number(mine[0].n), rowsInDatabase: Number(all[0].n) };
    } finally {
      await close();
    }
  } catch (e) {
    return { ...out, engine: c.engine, error: String(e?.message || e) };
  }
}
