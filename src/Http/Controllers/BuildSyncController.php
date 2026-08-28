<?php

namespace Readymate\BuildSync\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Readymate\BuildSync\Actions\CreateBuildArchive;
use Readymate\BuildSync\Actions\SyncBuildFromBase;
use Readymate\BuildSync\Http\Requests\SyncBuildRequest;
use Readymate\BuildSync\Support\BuildSyncState;

class BuildSyncController
{
    /**
     * The sync screen: a base URL input, any configured presets, what this
     * install currently has compiled, and the report from the previous run.
     */
    public function index(): View
    {
        $buildId = CreateBuildArchive::buildId();

        return view('build-sync::index', [
            'bases' => config('build-sync.bases', []),
            'lastBaseUrl' => session('build-sync.last_base_url', BuildSyncState::get('last_base_url', '')),
            'result' => session('build-sync.result'),
            'buildPath' => CreateBuildArchive::relativeBuildPath(),
            'buildId' => $buildId,
            'lastSyncedId' => BuildSyncState::get('last_synced_id'),
            'lastSyncedAt' => BuildSyncState::get('last_synced_at'),
            'tokenConfigured' => (string) config('build-sync.token', '') !== '',
        ]);
    }

    /**
     * Pull the compiled build from the named base and install it here. Callers
     * that want JSON — CI, a deploy hook, another service — get the report as
     * the response body; the UI gets it flashed to the session and rendered on
     * the next load.
     */
    public function store(SyncBuildRequest $request, SyncBuildFromBase $sync): JsonResponse|RedirectResponse
    {
        $result = $sync->handle($request->baseUrl(), $request->token(), $request->force());

        if ($request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()
            ->route('build-sync.index')
            ->with('build-sync.result', $result)
            ->with('build-sync.last_base_url', $request->baseUrl());
    }
}
