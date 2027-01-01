<?php

namespace App\Support;

/**
 * The tenant of the current request, from the files the control panel writes: every site of an app
 * with tenants (its own and each tenant's) has a folder, linked from shared/hosts/<hostname>, with
 * config.json. Its database and address are already in the environment of the request (the panel's
 * PHP pool loads the site's config.php first). A hostname with no site gets a 503, never another site.
 */
final class Tenant
{
    /** @return array<string, mixed>|null the tenant, or null on the app's own site */
    public static function current(): ?array
    {
        $shared = config('app.shared');
        if (! $shared || ! is_dir("{$shared}/hosts")) {
            return null; // No tenants: the app's one site.
        }
        $host = strtolower(request()->getHost());
        $file = "{$shared}/hosts/{$host}/config.json";
        if (! preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)*$/', $host) || ! is_file($file)) {
            abort(503);
        }
        $site = json_decode((string) file_get_contents($file), true);

        return ($site['site'] ?? null) === 'tenant' ? $site : null;
    }
}
