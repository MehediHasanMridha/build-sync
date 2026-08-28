<?php

use Illuminate\Support\Facades\Route;
use Readymate\BuildSync\Http\Controllers\BuildArchiveController;
use Readymate\BuildSync\Http\Controllers\BuildManifestController;
use Readymate\BuildSync\Http\Controllers\BuildSyncController;
use Readymate\BuildSync\Http\Middleware\VerifyBuildSyncToken;

/*
|--------------------------------------------------------------------------
| The sync UI
|--------------------------------------------------------------------------
|
| Whatever `ui.protection` holds is appended to `ui.middleware` while
| `ui.protected` is true, so the host app decides what "protected" means —
| 'auth', 'can:manage-builds', a custom guard, anything.
|
*/

if (config('build-sync.ui.enabled', true)) {
    $middleware = config('build-sync.ui.middleware', ['web']);

    if (config('build-sync.ui.protected', true)) {
        $middleware = array_merge($middleware, config('build-sync.ui.protection', []));
    }

    Route::middleware(array_values(array_unique($middleware)))
        ->prefix(config('build-sync.ui.path', 'build-sync'))
        ->group(function () {
            Route::get('/', [BuildSyncController::class, 'index'])->name('build-sync.index');
            Route::post('/', [BuildSyncController::class, 'store'])->name('build-sync.run');
        });
}

/*
|--------------------------------------------------------------------------
| The build endpoints
|--------------------------------------------------------------------------
|
| What another install reads when it names this one as its base: the current
| build id, and the build itself as one zip. Both token protected unless
| `build.protected` is explicitly turned off.
|
*/

if (config('build-sync.build.enabled', true)) {
    Route::middleware([...config('build-sync.build.middleware', ['api']), VerifyBuildSyncToken::class])
        ->group(function () {
            Route::get(config('build-sync.build.manifest_path', 'api/build-manifest'), BuildManifestController::class)
                ->name('build-sync.manifest');

            Route::get(config('build-sync.build.archive_path', 'api/build-archive'), BuildArchiveController::class)
                ->name('build-sync.archive');
        });
}
