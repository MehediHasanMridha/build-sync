<?php

namespace Readymate\BuildSync\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyBuildSyncToken
{
    /**
     * Guard the manifest and archive endpoints with the shared token.
     *
     * When `build-sync.build.protected` is false the request passes straight
     * through — that is the deliberate opt-out for an install nothing outside
     * can reach. While it is true, a missing configured token closes the
     * endpoints rather than opening them, so a forgotten BUILD_SYNC_TOKEN can
     * never leave the build downloadable by anyone.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('build-sync.build.protected', true)) {
            return $next($request);
        }

        $expected = (string) config('build-sync.token', '');

        if ($expected === '') {
            abort(403, 'Build sync is protected but no BUILD_SYNC_TOKEN is configured on this install.');
        }

        $header = (string) config('build-sync.token_header', 'X-Sync-Token');
        $provided = (string) ($request->header($header) ?? $request->bearerToken() ?? '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            abort(401, 'Invalid sync token.');
        }

        return $next($request);
    }
}
