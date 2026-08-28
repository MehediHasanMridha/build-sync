<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master switch
    |--------------------------------------------------------------------------
    |
    | When false the package registers no routes at all. Useful for turning the
    | whole feature off in production without removing the dependency.
    |
    */

    'enabled' => env('BUILD_SYNC_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Shared token
    |--------------------------------------------------------------------------
    |
    | Every install that takes part in a sync shares this token. A base install
    | uses it to decide who may download its build; a client install sends it
    | when pulling. Set the SAME value in every project that syncs together.
    |
    */

    'token' => env('BUILD_SYNC_TOKEN'),

    /*
    | The header the token travels in.
    */

    'token_header' => env('BUILD_SYNC_TOKEN_HEADER', 'X-Sync-Token'),

    /*
    |--------------------------------------------------------------------------
    | The build directory
    |--------------------------------------------------------------------------
    |
    | Where Vite writes its compiled output, relative to public/. This is what a
    | base install packages up and what a client install replaces. The staging
    | and rollback directories sit beside it and exist only mid-swap.
    |
    */

    'build_path' => env('BUILD_SYNC_BUILD_PATH', 'build'),

    /*
    | Where archives, downloads and the last-synced record are kept, relative to
    | the storage directory.
    */

    'workspace' => env('BUILD_SYNC_WORKSPACE', 'app/build-sync'),

    /*
    |--------------------------------------------------------------------------
    | Outgoing requests
    |--------------------------------------------------------------------------
    |
    | 'timeout' covers the small manifest request; 'download_timeout' covers the
    | archive itself, which on a slow shared host can take minutes. Only turn
    | TLS verification off for local installs using a self-signed certificate.
    |
    */

    'timeout' => (int) env('BUILD_SYNC_TIMEOUT', 30),

    'download_timeout' => (int) env('BUILD_SYNC_DOWNLOAD_TIMEOUT', 600),

    'verify_ssl' => env('BUILD_SYNC_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | The sync UI
    |--------------------------------------------------------------------------
    |
    | The screen with the base URL input. Set 'protected' to false to open it to
    | anyone who knows the path — appropriate for a local install, never for a
    | reachable one. When true, everything in 'protection' is appended to
    | 'middleware', so point that at whatever guard the host app uses.
    |
    */

    'ui' => [
        'enabled' => env('BUILD_SYNC_UI_ENABLED', true),
        'path' => env('BUILD_SYNC_UI_PATH', 'build-sync'),
        'middleware' => ['web'],
        'protected' => env('BUILD_SYNC_UI_PROTECTED', true),
        'protection' => ['auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | The build endpoints
    |--------------------------------------------------------------------------
    |
    | What a client install reads when it points at THIS install as its base.
    | The manifest endpoint answers with the current build id — cheap enough to
    | poll — and the archive endpoint streams the compiled build as one zip.
    |
    | Leave 'protected' true unless the base is unreachable from the internet.
    | With it true and no token configured, both endpoints refuse every request
    | rather than silently opening themselves.
    |
    */

    'build' => [
        'enabled' => env('BUILD_SYNC_ENDPOINTS_ENABLED', true),
        'manifest_path' => env('BUILD_SYNC_MANIFEST_PATH', 'api/build-manifest'),
        'archive_path' => env('BUILD_SYNC_ARCHIVE_PATH', 'api/build-archive'),
        'middleware' => ['api'],
        'protected' => env('BUILD_SYNC_ENDPOINTS_PROTECTED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Known bases
    |--------------------------------------------------------------------------
    |
    | Bases offered as one-click presets in the UI, so the projects you sync
    | from regularly need not be typed out. The URL is still editable.
    |
    |   'bases' => [
    |       ['label' => 'Production', 'url' => 'https://app.example.com'],
    |       ['label' => 'Staging',    'url' => 'https://staging.example.com'],
    |   ],
    |
    */

    'bases' => [
        //
    ],

];
