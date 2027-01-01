<?php

use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Tenant sites only, one codebase: every site is a tenant (templates too), and the panel sets the
 * tenant's own database (DB_*) on the requests to its hostnames.
 */
$visit = function () {
    $tenant = Tenant::current();
    $id = $tenant['id'] ?? null;
    DB::table('visits')->insert(['tenant_id' => $id, 'created_at' => now()]);

    return [
        'stack' => 'laravel',
        'tenancy' => 'tenants',
        'site' => $tenant['name'] ?? 'main site',
        'tenant' => $id,
        'engine' => DB::connection()->getDriverName(),
        'database' => basename((string) DB::connection()->getDatabaseName()),
        'visits' => DB::table('visits')->count(),
    ];
};

Route::get('/', fn () => response()->json($visit()));
Route::get('/visit', fn () => response()->json($visit()));
